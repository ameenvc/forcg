<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LinkedinAchievementPublisher
{
    public function ready(): bool
    {
        return app(LinkedinConnection::class)->ready() && Schema::hasTable('linkedin_post_attempts');
    }

    public function publish(string $guard, int $accountId, string $attempt, string $caption, string $poster, string $visibility): array
    {
        $key = ['guard' => $guard, 'account_id' => $accountId, 'attempt' => $attempt];
        $attempts = DB::table('linkedin_post_attempts');
        $previous = (clone $attempts)->where($key)->first();
        if ($previous) return $this->previousResult($previous);

        $connection = DB::table('linkedin_connections')->where('guard', $guard)->where('account_id', $accountId)
            ->where('expires_at', '>', now())->first(['subject', 'access_token']);
        if (!$connection || !preg_match('/^[a-zA-Z0-9_-]{1,191}$/D', $connection->subject)) {
            return ['status' => 'failed', 'message' => 'Connect or reconnect your LinkedIn account before posting.'];
        }

        if (!$attempts->insertOrIgnore($key + ['status' => 'preparing', 'created_at' => now(), 'updated_at' => now()])) {
            return $this->previousResult((clone $attempts)->where($key)->first());
        }

        $submitting = false;
        try {
            $token = Crypt::decryptString($connection->access_token);
            $owner = 'urn:li:person:'.$connection->subject;
            $asset = $this->upload($token, $owner, $poster);

            // Once the publish call begins, a lost response could still mean LinkedIn created the post.
            $this->record($key, 'submitting');
            $submitting = true;
            $response = $this->api($token)->post('https://api.linkedin.com/v2/ugcPosts', [
                'author' => $owner,
                'lifecycleState' => 'PUBLISHED',
                'specificContent' => ['com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => ['text' => $caption],
                    'shareMediaCategory' => 'IMAGE',
                    'media' => [['status' => 'READY', 'media' => $asset]],
                ]],
                'visibility' => ['com.linkedin.ugc.MemberNetworkVisibility' => $visibility],
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $urn = $response->header('X-RestLi-Id') ?: ($data['id'] ?? null);
                $this->record($key, 'published', is_string($urn) && strlen($urn) <= 191 ? $urn : null);
                return ['status' => 'published', 'message' => 'Published to LinkedIn.'];
            }

            if (in_array($response->status(), [400, 401, 403, 404, 413, 422, 429], true)) {
                $this->record($key, 'failed');
                return ['status' => 'failed', 'message' => 'LinkedIn declined the post. Check your connection and the caption before trying again.'];
            }
        } catch (\Exception $error) {
            if (!$submitting) {
                $this->record($key, 'failed');
                return ['status' => 'failed', 'message' => 'The poster could not be uploaded. Check your LinkedIn connection before trying again.'];
            }
        }

        $this->record($key, 'unconfirmed');

        return $this->previousResult((object) ['status' => 'unconfirmed']);
    }

    private function upload(string $token, string $owner, string $png): string
    {
        $registration = $this->api($token)->post('https://api.linkedin.com/v2/assets?action=registerUpload', [
            'registerUploadRequest' => [
                'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
                'owner' => $owner,
                'serviceRelationships' => [[
                    'relationshipType' => 'OWNER',
                    'identifier' => 'urn:li:userGeneratedContent',
                ]],
            ],
        ]);
        $data = $registration->json();
        $asset = $data['value']['asset'] ?? null;
        $url = $data['value']['uploadMechanism']['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl'] ?? null;

        if (!$registration->successful() || !is_string($asset) || !preg_match('/^urn:li:digitalmediaAsset:[a-zA-Z0-9_-]+$/D', $asset)
            || !is_string($url) || !$this->isLinkedinUploadUrl($url)) {
            throw new RuntimeException('LinkedIn upload registration failed.');
        }

        $uploaded = Http::withToken($token)->withOptions(['allow_redirects' => false])
            ->timeout(20)->withBody($png, 'image/png')->put($url);
        if (!$uploaded->successful()) throw new RuntimeException('LinkedIn image upload failed.');

        return $asset;
    }

    private function api(string $token)
    {
        return Http::withToken($token)->withHeaders(['X-Restli-Protocol-Version' => '2.0.0'])->acceptJson()
            ->withOptions(['allow_redirects' => false])->timeout(15);
    }

    private function isLinkedinUploadUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? '') === 'https' && ($parts['port'] ?? 443) === 443
            && !isset($parts['user']) && !isset($parts['pass'])
            && (substr($host, -13) === '.linkedin.com' || substr($host, -10) === '.licdn.com');
    }

    private function record(array $key, string $status, ?string $urn = null): void
    {
        DB::table('linkedin_post_attempts')->where($key)->update([
            'status' => $status, 'post_urn' => $urn, 'updated_at' => now(),
        ]);
    }

    private function previousResult(?object $attempt): array
    {
        if (($attempt->status ?? null) === 'published') {
            return ['status' => 'published', 'message' => 'This post was already published to LinkedIn.'];
        }
        if (($attempt->status ?? null) === 'failed') {
            return ['status' => 'failed', 'message' => 'This attempt failed. Review the post before trying again.'];
        }

        return ['status' => 'unconfirmed', 'message' => 'The post may still be processing. Check your LinkedIn activity before submitting again.'];
    }
}
