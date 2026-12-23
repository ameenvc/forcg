<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;

/** Cached logical size of readable explorer files; not host disk/quota usage. */
class DocumentStorageUsage
{
    public function read($actor, bool $refresh = false): array
    {
        $roots = app(DocumentLibrary::class)->roots();
        $permissions = app(RequestPermissions::class)->records($actor->id)->pluck('key')->sort()->values()->all();
        $key = 'document-storage-usage:' . hash('sha256', get_class($actor) . ':' . $actor->id . ':' . $actor->email . ':' . json_encode([$roots, $permissions]));
        if (!$refresh && ($cached = Cache::get($key))) return $cached;
        if (!Cache::add($key . ':calculating', true, 30)) return Cache::get($key) ?: ['state' => 'calculating'];
        try {
            $data = $this->calculate();
            Cache::put($key, $data, (int) config('document_library.usage_cache_seconds', 300));
            return $data;
        } finally {
            Cache::forget($key . ':calculating');
        }
    }

    private function calculate(): array
    {
        $started = microtime(true);
        $library = app(DocumentLibrary::class);$engine = $library->engine();
        $localBases = [];
        foreach ($library->roots() as $configured) {
            if (($configured['driver'] ?? '') === 'LocalFileSystem' && !empty($configured['path']) && ($base = realpath($configured['path']))) $localBases[] = $base;
        }
        $opened = $engine->exec('open', ['target' => '', 'init' => 1, 'tree' => 1]);
        if (!empty($opened['error'])) throw new \RuntimeException('Storage totals are temporarily unavailable.');
        $queue = []; $seen = []; $files = 0; $folders = 0; $bytes = 0; $complete = true; $entries = 0;
        foreach ($opened['files'] ?? [] as $root) {
            if (($root['mime'] ?? '') !== 'directory' || !empty($root['phash']) || strtolower($root['name']) === 'request attachments') continue;
            if (empty($root['read']) || !empty($root['hidden'])) continue;
            $rootPath = $engine->realpath($root['hash']);
            $base = is_string($rootPath) && $rootPath !== '' ? realpath($rootPath) : false;
            if (!$base || !in_array($base, $localBases, true)) {$complete = false;continue;}
            $queue[] = [$root['hash'], $base];
        }
        $maxEntries = max(1, (int) config('document_library.usage_max_entries', 20000));
        while ($queue) {
            if ($entries >= $maxEntries || microtime(true) - $started >= (float) config('document_library.usage_max_seconds', 2)) {$complete = false;break;}
            [$hash, $base] = array_pop($queue);$volume = $engine->getVolume($hash);
            $children = $volume ? $volume->scandir($hash) : false;
            if ($children === false) {$complete = false;continue;}
            foreach ($children as $file) {
                if (++$entries > $maxEntries || microtime(true) - $started >= (float) config('document_library.usage_max_seconds', 2)) {$complete = false;break 2;}
                if (empty($file['read']) || !empty($file['hidden']) || isset($file['target']) || substr($file['name'], 0, 1) === '.') continue;
                $filePath = $engine->realpath($file['hash']);
                $real = is_string($filePath) && $filePath !== '' ? realpath($filePath) : false;
                if (!$real || strpos($real, $base . DIRECTORY_SEPARATOR) !== 0 || isset($seen[$real])) continue;
                $seen[$real] = true;
                if ($file['mime'] === 'directory') {$folders++;$queue[] = [$file['hash'], $base];}
                elseif (is_file($real)) {$files++;$bytes += max(0, (int) ($file['size'] ?? 0));}
            }
        }
        return ['state' => 'ready', 'bytes' => $bytes, 'files' => $files, 'folders' => $folders,
            'complete' => $complete, 'calculated_at' => now()->toIso8601String(),
            'scope' => 'Readable document-library files. Excludes request attachments, hidden files and symbolic links.'];
    }
}
