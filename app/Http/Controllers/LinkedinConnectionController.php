<?php

namespace App\Http\Controllers;

use App\Services\LinkedinConnection;
use App\Services\LinkedinAchievementPublisher;
use App\User;
use Illuminate\Http\Request;

class LinkedinConnectionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa', 'throttle:12,1']);
    }

    public function connect(Request $request, LinkedinConnection $linkedin)
    {
        [$guard, $accountId, $profile] = $this->account($request);
        if (!$linkedin->ready()) {
            return redirect()->route($profile)->with('error', 'LinkedIn connection is unavailable.');
        }

        $state = bin2hex(random_bytes(32));
        $request->session()->put('linkedin.authorization', [
            'state' => $state, 'guard' => $guard, 'account_id' => $accountId, 'expires' => time() + 600,
        ]);

        return redirect()->away($linkedin->authorizationUrl($state));
    }

    public function callback(Request $request, LinkedinConnection $linkedin)
    {
        [$guard, $accountId, $profile] = $this->account($request);
        $pending = $request->session()->pull('linkedin.authorization');
        $state = $request->query('state');

        if (!$pending || !is_string($state) || !hash_equals($pending['state'], $state)
            || $pending['guard'] !== $guard || $pending['account_id'] !== $accountId || $pending['expires'] < time()) {
            return redirect()->route($profile)->with('error', 'The LinkedIn connection request expired or was invalid. Start again from My Profile.');
        }

        $code = $request->query('code');
        if (!$linkedin->ready() || !is_string($code) || $code === '' || strlen($code) > 4096) {
            return redirect()->route($profile)->with('error', 'LinkedIn was not connected. You can try again from My Profile.');
        }

        try {
            $linkedin->save($guard, $accountId, $linkedin->exchange($code));
        } catch (\Exception $error) {
            return redirect()->route($profile)->with('error', 'Could not connect to LinkedIn. Check the requested permissions and try again.');
        }

        return redirect()->route($profile)->with('success', 'LinkedIn account connected.');
    }

    public function disconnect(Request $request, LinkedinConnection $linkedin)
    {
        [$guard, $accountId, $profile] = $this->account($request);
        $request->session()->forget('linkedin.authorization');
        $linkedin->disconnect($guard, $accountId);

        return redirect()->route($profile)->with('success', 'LinkedIn account disconnected from cgbod.');
    }

    public function publish(Request $request, LinkedinAchievementPublisher $publisher)
    {
        abort_unless($publisher->ready(), 503);
        $data = $request->validate([
            'confirmed' => 'required|accepted',
            'attempt' => 'required|uuid',
            'caption' => 'required|string|max:3000',
            'poster' => 'required|file|mimes:png|max:5120|dimensions:width=1080,height=1080',
            'visibility' => 'required|in:CONNECTIONS,PUBLIC',
        ]);

        [$guard, $accountId] = $this->account($request);
        $poster = file_get_contents($data['poster']->getRealPath());
        abort_if($poster === false, 422, 'The poster could not be read.');
        $result = $publisher->publish($guard, $accountId, $data['attempt'], $data['caption'], $poster, $data['visibility']);

        return response()->json($result, ['published' => 200, 'failed' => 422, 'unconfirmed' => 409][$result['status']])
            ->header('Cache-Control', 'private, no-store');
    }

    private function account(Request $request): array
    {
        $actor = $request->user();
        $employee = $actor instanceof User;

        return [$employee ? 'web' : 'admin', (int) $actor->id, $employee ? 'user.profile' : 'admin.profile'];
    }
}
