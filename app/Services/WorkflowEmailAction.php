<?php

namespace App\Services;

use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Route;

class WorkflowEmailAction
{
    public function fallback(string $module, $body, bool $plainText = false): ?array
    {
        $destination = config('my_board.modules.'.$module);
        if (!$destination || !Route::has($destination[1])) return null;

        // Existing task and record links take precedence over a register link.
        // Parse Markdown links as well as HTML anchors.
        if (preg_match('~<a\b[^>]*\bhref\s*=\s*["\x27](?:https?://|/)[^"\x27]+~i', (string) Markdown::parse($body))) {
            return null;
        }

        if ($plainText && preg_match('~https?://[^\s<]+~i', (string) $body)) return null;

        $route = $module === 'objectives' ? 'objectives.portfolio' : $destination[1];
        return ['url'=>rtrim(config('app.url'),'/').route($route,[],false),'label'=>'Open '.$destination[0]];
    }

    public function textWithLinks($body): string
    {
        $withLinks = preg_replace_callback('~<a\b[^>]*\bhref\s*=\s*(["\x27])((?:https?://|/)[^"\x27]+)\1[^>]*>(.*?)</a>~is', function ($match) {
            $url = strpos($match[2],'/') === 0 ? rtrim(config('app.url'),'/').$match[2] : $match[2];
            return trim(strip_tags($match[3])).': '.$url;
        }, (string) $body);

        return strip_tags($withLinks);
    }
}
