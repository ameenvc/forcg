<?php
namespace App\Services;

use App\User;
use App\UserGate;
use Illuminate\Support\Facades\DB;

/** Permission snapshots live on the current request, never in a process/global cache. */
class RequestPermissions
{
    const ATTRIBUTE = 'request_permission_snapshot';

    public function userFor($actor)
    {
        if (!$actor || !$actor->email) return null;
        // A rolled-back transaction must never leave a cached grant behind.
        if (DB::connection()->transactionLevel() > 0) return User::where('email', $actor->email)->first();
        $snapshot = request()->attributes->get(self::ATTRIBUTE, []);
        $email = (string) $actor->email;
        if (!array_key_exists($email, $snapshot['users'] ?? [])) {
            $snapshot['users'][$email] = User::where('email', $email)->first();
            request()->attributes->set(self::ATTRIBUTE, $snapshot);
        }
        return $snapshot['users'][$email];
    }

    public function records($userId)
    {
        if (DB::connection()->transactionLevel() > 0) return UserGate::where('users_id', $userId)->get();
        $snapshot = request()->attributes->get(self::ATTRIBUTE, []);
        $key = (string) $userId;
        if (!array_key_exists($key, $snapshot['gates'] ?? [])) {
            $snapshot['gates'][$key] = UserGate::where('users_id', $userId)->get();
            request()->attributes->set(self::ATTRIBUTE, $snapshot);
        }
        return $snapshot['gates'][$key];
    }

    public function allows($actor, string $key): bool
    {
        $user = $this->userFor($actor);
        return $user && $this->records($user->id)->contains('key', $key);
    }

    public function forget(): void
    {
        request()->attributes->remove(self::ATTRIBUTE);
    }
}
