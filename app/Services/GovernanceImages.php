<?php

namespace App\Services;

class GovernanceImages
{
    public const TAG = '~<img\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i';

    private const MIME_EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function filename(string $src): ?string
    {
        $parts = parse_url(html_entity_decode(trim($src), ENT_QUOTES, 'UTF-8'));
        if ($parts === false || (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true))) {
            return null;
        }
        if (!preg_match('~/(?:storage/document_images|user/doc/governance-image)/([^/]+)$~', '/'.ltrim($parts['path'] ?? '', '/'), $match)) {
            return null;
        }

        $filename = rawurldecode($match[1]);
        if (!$this->validFilename($filename)) {
            return null;
        }

        $hosts = [
            request()->getHost(),
            parse_url((string) config('app.url'), PHP_URL_HOST),
            parse_url((string) config('app.asset_url'), PHP_URL_HOST),
            parse_url((string) config('filesystems.disks.public.url'), PHP_URL_HOST),
        ];
        // Older rich text can still contain a previous deployment's host.
        $generated = preg_match('/^(?:[a-f0-9]{32}_[0-9]+_[0-9]+|[a-f0-9]{64})\./i', $filename);
        return !isset($parts['host']) || $generated || in_array(strtolower($parts['host']), array_map('strtolower', array_filter($hosts)), true)
            ? $filename : null;
    }

    private function validFilename(string $filename): bool
    {
        return preg_match('/^[\pL\pN _.-]+\.(?:png|jpe?g|gif|webp)$/iuD', $filename) === 1;
    }

    public function path(string $filename): ?string
    {
        if (!$this->validFilename($filename)) {
            return null;
        }
        $directories = [
            rtrim(config('filesystems.disks.public.root', storage_path('app/public')), '/').'/document_images',
            public_path('storage/document_images'),
        ];
        foreach ($directories as $directory) {
            $root = realpath($directory);
            $path = $root ? realpath($root.DIRECTORY_SEPARATOR.$filename) : false;
            if (!$path || strpos($path, $root.DIRECTORY_SEPARATOR) !== 0 || !is_file($path) || !is_readable($path) || filesize($path) > 6000000) {
                continue;
            }
            $size = @getimagesize($path);
            if ($size && isset(self::MIME_EXTENSIONS[$size['mime']]) && $size[0] * $size[1] <= 16000000) {
                return $path;
            }
        }
        return null;
    }

    public function url(string $filename): string
    {
        return route('doc.governance-image', ['filename' => $filename], false);
    }

    public function forBrowser(string $html): string
    {
        return preg_replace_callback(self::TAG, function ($tag) {
            return preg_replace_callback('~"[^"]*"|\'[^\']*\'|(?<prefix>\ssrc\s*=\s*)(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\'|(?<bare>[^\s>]+))~is', function ($attribute) {
                if (!isset($attribute['prefix'])) {
                    return $attribute[0];
                }
                $source = ($attribute['double'] ?? '') ?: (($attribute['single'] ?? '') ?: ($attribute['bare'] ?? ''));
                $filename = $this->filename($source);
                if ($filename) {
                    return $attribute['prefix'].'"'.e($this->url($filename)).'"';
                }
                $path = parse_url(html_entity_decode($source, ENT_QUOTES, 'UTF-8'), PHP_URL_PATH);
                if ($path && preg_match('~/user/doc/content-import/preview/([a-f0-9-]{36})$~i', $path, $match)) {
                    return $attribute['prefix'].'"'.e(route('doc.import.preview', ['id' => $match[1]], false)).'"';
                }
                return $attribute[0];
            }, $tag[0]);
        }, $html);
    }

    public function store(string $bytes): ?string
    {
        if (strlen($bytes) > 6000000) {
            return null;
        }
        $size = @getimagesizefromstring($bytes);
        $extension = $size ? (self::MIME_EXTENSIONS[$size['mime']] ?? null) : null;
        if (!$extension || $size[0] * $size[1] > 16000000) {
            return null;
        }

        $filename = hash('sha256', $bytes).'.'.$extension;
        $disk = \Storage::disk('public');
        $path = 'document_images/'.$filename;
        return $disk->exists($path) || $disk->put($path, $bytes) ? $filename : null;
    }
}
