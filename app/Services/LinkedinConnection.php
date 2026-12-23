<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LinkedinConnection
{
    private const SCOPE = 'openid profile w_member_social';

    public function ready(): bool
    {
        return $this->setupIssues() === [];
    }

    public function setupIssues(): array
    {
        $issues = [];
        if (!config('services.linkedin.client_id') || !config('services.linkedin.client_secret')) {
            $issues[] = 'LinkedIn app credentials are missing.';
        }

        $redirect = config('services.linkedin.redirect');
        if (!is_string($redirect) || !filter_var($redirect, FILTER_VALIDATE_URL)
            || parse_url($redirect, PHP_URL_SCHEME) !== 'https'
            || substr((string) parse_url($redirect, PHP_URL_PATH), -26) !== '/profile/linkedin/callback') {
            $issues[] = 'The LinkedIn callback must be the HTTPS /profile/linkedin/callback URL registered for this tenant.';
        }
        if (!Schema::hasTable('linkedin_connections')) {
            $issues[] = 'The LinkedIn connections migration is pending.';
        }

        return $issues;
    }

    public function authorizationUrl(string $state): string
    {
        return 'https://www.linkedin.com/oauth/v2/authorization?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.linkedin.client_id'),
            'redirect_uri' => config('services.linkedin.redirect'),
            'state' => $state,
            'scope' => self::SCOPE,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code): array
    {
        $token = Http::asForm()->acceptJson()->timeout(10)->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.linkedin.redirect'),
            'client_id' => config('services.linkedin.client_id'),
            'client_secret' => config('services.linkedin.client_secret'),
        ]);
        $grant = $token->json();
        $access = $grant['access_token'] ?? null;
        $expires = (int) ($grant['expires_in'] ?? 0);
        $scope = $grant['scope'] ?? null;
        if (!$token->successful() || !is_string($access) || $access === '' || $expires < 1
            || (is_string($scope) && !in_array('w_member_social', preg_split('/[\s,]+/', trim($scope)), true))) {
            throw new RuntimeException('LinkedIn did not grant member posting access.');
        }

        $profile = Http::withToken($access)->acceptJson()->timeout(10)->get('https://api.linkedin.com/v2/userinfo');
        $identity = $profile->json();
        $subject = $identity['sub'] ?? null;
        if (!$profile->successful() || !is_string($subject) || $subject === '' || strlen($subject) > 191) {
            throw new RuntimeException('LinkedIn did not return an account identifier.');
        }

        $name = $identity['name'] ?? null;

        return [
            'subject' => $subject,
            'display_name' => is_string($name) ? mb_substr($name, 0, 191) : null,
            'access_token' => Crypt::encryptString($access),
            'expires_at' => now()->addSeconds($expires),
        ];
    }

    public function status(string $guard, int $accountId): ?object
    {
        if (!Schema::hasTable('linkedin_connections')) return null;

        return DB::table('linkedin_connections')->where('guard', $guard)->where('account_id', $accountId)
            ->first(['display_name', 'expires_at']);
    }

    public function save(string $guard, int $accountId, array $values): void
    {
        DB::table('linkedin_connections')->updateOrInsert(['guard' => $guard, 'account_id' => $accountId], $values);
    }

    public function disconnect(string $guard, int $accountId): void
    {
        if (Schema::hasTable('linkedin_connections')) {
            DB::table('linkedin_connections')->where('guard', $guard)->where('account_id', $accountId)->delete();
        }
    }
}
