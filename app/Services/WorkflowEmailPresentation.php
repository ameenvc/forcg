<?php

namespace App\Services;

use Illuminate\Mail\Markdown;

class WorkflowEmailPresentation
{
    public function legacy(string $module, $body): ?string
    {
        $label = config('my_board.modules.'.$module.'.0');
        if (!$label || strpos((string) $body, 'mail-notice-kicker') !== false) {
            return null;
        }

        $html = (string) Markdown::parse($body);
        $html = preg_replace('~<p>\s*Module:\s*[^<>]+</p>\s*~i', '', $html, 1);
        $heading = $label.' notification';
        if (preg_match('~^\s*<p>\s*<strong>([^<>]+)</strong>\s*</p>~i', $html, $match)) {
            $heading = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
            $html = substr($html, strlen($match[0]));
        }

        $html = preg_replace_callback('~<p>(.*?)</p>~is', function ($paragraph) {
            $lines = preg_split('~<br\s*/?>~i', trim($paragraph[1]));
            $facts = [];
            $output = [];
            $flush = function () use (&$facts, &$output) {
                if (!$facts) return;
                if (count($facts) === 1) {
                    $output[] = '<p>'.$facts[0][0].'</p>';
                } else {
                    $table = '<table class="mail-notice-facts" cellspacing="0" cellpadding="0">';
                    foreach ($facts as [, $label, $value]) {
                        $table .= '<tr><th scope="row">'.$label.'</th><td>'.$value.'</td></tr>';
                    }
                    $output[] = $table.'</table>';
                }
                $facts = [];
            };
            foreach ($lines as $line) {
                $line = trim($line);
                if (preg_match('~^([^<>:]{2,65}):\s*<strong>([^<>]+)</strong>$~i', $line, $match)) {
                    $facts[] = $match;
                } else {
                    $flush();
                    if ($line !== '') $output[] = '<p>'.$line.'</p>';
                }
            }
            $flush();

            // Preserve paragraphs that contain no compatible facts exactly as rendered.
            return strpos(implode('', $output), 'mail-notice-facts') === false ? $paragraph[0] : implode("\n", $output);
        }, $html);

        return '<p class="mail-notice-kicker">'.e($label).'</p>'."\n"
            .'<h1>'.e($heading).'</h1>'."\n".$html;
    }
}
