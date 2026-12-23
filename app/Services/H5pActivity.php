<?php

namespace App\Services;

class H5pActivity
{
    public function embedUrl(?string $url, string $appHost): ?string
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $allowedHosts = array_map('strtolower', config('learning.h5p_hosts', []));
        $valid = ($parts['scheme'] ?? '') === 'https'
            && !isset($parts['user'])
            && ($parts['port'] ?? 443) === 443
            && $host !== strtolower($appHost)
            && in_array($host, $allowedHosts, true);

        return $valid ? $url : null;
    }
}
