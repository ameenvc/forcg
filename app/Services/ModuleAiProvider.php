<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ModuleAiProvider
{
    public static function mode(string $profile = 'mishal'): string
    {
        if (config('mishal.mode') === 'local') {
            return config('mishal.local_model') ? 'local' : ($profile === 'mishal' ? 'guided' : 'demo');
        }

        return (string) config($profile.'.mode', 'guided');
    }

    public static function available(string $profile = 'mishal'): bool
    {
        $mode = self::mode($profile);

        return $mode === 'local' || ($mode === 'openai' && config($profile.'.key'));
    }

    public static function complete(string $profile, int $timeout, array $payload)
    {
        if (!self::available($profile)) {
            throw new RuntimeException('AI provider is not configured.');
        }

        $local = self::mode($profile) === 'local';
        $endpoint = $local ? (string) config('mishal.local_url') : 'https://api.openai.com/v1/chat/completions';
        $token = config($local ? 'mishal.local_token' : $profile.'.key');
        $payload['model'] = config($local ? 'mishal.local_model' : $profile.'.model');

        $options = ['allow_redirects' => false, 'connect_timeout' => 5];
        if ($local) {
            self::validateLocalEndpoint($endpoint);
            $options['proxy'] = '';
            if (isset($payload['max_completion_tokens'])) {
                $payload['max_tokens'] = $payload['max_completion_tokens'];
                unset($payload['max_completion_tokens']);
            }
        }

        $request = Http::withOptions($options)->timeout($timeout);
        if ($token) {
            $request = $request->withToken($token);
        }

        return $request->post($endpoint, $payload)->throw();
    }

    public static function validateLocalEndpoint(string $endpoint): void
    {
        $parts = parse_url($endpoint);
        $host = strtolower(trim($parts['host'] ?? '', '[]'));
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        $privateIp = filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false;
        if (!filter_var($endpoint, FILTER_VALIDATE_URL) || (!$local && !$privateIp)
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new RuntimeException('Michael requires a loopback or private IP model endpoint.');
        }
    }
}
