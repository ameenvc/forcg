<?php

namespace App\Services\Mishal;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class RecordIndex
{
    public function rememberMenu(string $html): void
    {
        if (!config('mishal.enabled', true) || !request()->hasSession() || !class_exists(DOMDocument::class)) {
            return;
        }

        $document = new DOMDocument();
        if (!$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET)) {
            return;
        }

        $xpath = new DOMXPath($document);
        $entries = [];
        $site = parse_url(url('/'));
        foreach ($xpath->query('//a[@href][.//span[contains(concat(" ", normalize-space(@class), " "), " nav-main-link-name ")]]') as $link) {
            $href = parse_url($link->getAttribute('href'));
            $path = $href['path'] ?? '';
            if ((isset($href['host']) && strcasecmp($href['host'], $site['host'] ?? '') !== 0)
                || (isset($href['scheme']) && !in_array($href['scheme'], ['http', 'https'], true))
                || !preg_match('~^/(?:user|admin)(?:/|$)~', $path)
                || (strpos($path, '/admin') === 0 && !Auth::guard('admin')->check())
                || preg_match('~/(?:logout|delete|remove)(?:/|$)~i', $path)) {
                continue;
            }

            $labelNode = $xpath->query('.//span[contains(concat(" ", normalize-space(@class), " "), " nav-main-link-name ")]', $link)->item(0);
            $label = trim(preg_replace('/\s+/u', ' ', $labelNode->textContent));
            $module = $xpath->evaluate('string(ancestor::li[@data-sidebar-module][1]/@data-sidebar-module)', $link);
            if ($label === '' || strlen($label) > 150) {
                continue;
            }
            $destination = $path.(isset($href['query']) ? '?'.$href['query'] : '').(isset($href['fragment']) ? '#'.$href['fragment'] : '');
            $entries[$label.'|'.$destination] = ['label' => $label, 'url' => $destination, 'module' => $module];
        }

        $menu = ['at' => time(), 'entries' => array_values($entries)];
        $key = $this->sessionKey();
        $previous = request()->session()->get($key, []);
        if (($previous['entries'] ?? null) !== $menu['entries'] || ($previous['at'] ?? 0) < time() - 300) {
            request()->session()->put($key, $menu);
        }
    }

    private function sessionKey(): string
    {
        $admin = Auth::guard('admin')->check();
        return 'mishal.menu.'.($admin ? 'admin.' : 'web.').(Auth::id() ?? 0);
    }

    public function entries(array $context, array $authorizedModules): array
    {
        $entries = [];
        $modules = config('my_board.modules', []);
        foreach (array_intersect_key($modules, array_flip($authorizedModules)) as $key => $module) {
            if (Route::has($module[1])) {
                $entries[$key] = ['label'=>$module[0], 'module'=>$key, 'url'=>route($module[1], [], false),
                    'aliases'=>config('mishal_module_aliases.'.$key, []), 'kind'=>'module'];
            }
        }

        $feeds = config('my_board.sources', []);
        $connected = collect($context['modules'] ?? [])->keyBy('key');
        foreach ($feeds as $key => $source) {
            $module = $source['module'];
            if (!isset($entries[$module]) || in_array($module, ['hr', 'occhealth'], true)) {
                continue;
            }
            $feed = collect($connected->get($module)['feeds'] ?? [])->firstWhere('key', $key);
            $feedRoute = $source['route'] ?? null;
            $entries['feed:'.$key] = [
                'label'=>$source['label'] ?? $feed['name'] ?? ucwords(str_replace('_', ' ', $key)),
                'module'=>$module, 'url'=>$feedRoute && Route::has($feedRoute) ? route($feedRoute, [], false) : $entries[$module]['url'], 'kind'=>'feed', 'feed'=>$key,
                'aliases'=>array_merge([str_replace('_', ' ', $source['table'])], $source['aliases'] ?? []),
            ];
        }

        if (isset($entries['documentmanagement']) && app(\App\Services\DocumentWorkspace::class)->canAccess(Auth::user())) {
            foreach (['doc.home' => ['Document Master List', 'master', ['documents', 'master list']],
                'doc.governancehub' => ['Governance Hub', 'hub', ['published governance documents']]] as $route => [$label, $kind, $aliases]) {
                if (Route::has($route)) {
                    $entries['register:'.$kind] = ['label'=>$label, 'module'=>'documentmanagement', 'url'=>route($route, [], false),
                        'kind'=>$kind, 'aliases'=>$aliases];
                }
            }
        }

        if (isset($entries['register:master']) && \Illuminate\Support\Facades\Schema::hasColumns('doctypes', ['id', 'typename'])) {
            foreach (\App\Doctype::orderBy('id')->get(['id', 'typename']) as $type) {
                $label = trim((string) $type->typename);
                if ($label === '') continue;
                $aliases = [$label.'s'];
                foreach (config('mishal_module_aliases.document_types', []) as $canonical => $terms) {
                    if (in_array(strtolower($label), $terms, true)) $aliases[] = $canonical;
                }
                $entries['document-type:'.$type->id] = ['label'=>$label, 'module'=>'documentmanagement',
                    'kind'=>'master', 'document_type_id'=>(int) $type->id,
                    'url'=>route('doc.home', ['document_type_id'=>$type->id], false), 'aliases'=>$aliases];
                if (isset($entries['register:hub'])) {
                    $entries['hub-type:'.$type->id] = array_replace($entries['document-type:'.$type->id], [
                        'kind'=>'hub', 'label'=>'Governance Hub '.$label,
                        'aliases'=>array_map(fn ($alias) => 'Governance Hub '.$alias, array_merge([$label], $aliases)),
                        'scoped_aliases'=>array_merge([$label], $aliases),
                        'url'=>route('doc.governancehub', ['document_type_id'=>$type->id], false),
                    ]);
                }
            }
        }

        $menu = request()->hasSession() ? request()->session()->get($this->sessionKey(), []) : [];
        if (($menu['at'] ?? 0) >= time() - 600) {
            foreach ($menu['entries'] as $entry) {
                if ($entry['module'] !== '' && $entry['module'] !== 'esg_scoring' && !isset($entries[$entry['module']])) {
                    continue;
                }
                $key = 'menu:'.substr(hash('sha256', $entry['label'].'|'.$entry['url']), 0, 20);
                $entries[$key] = $entry + ['kind'=>'menu', 'aliases'=>[]];
            }
        }

        return $entries;
    }

    public function matches(string $subject, array $entries): array
    {
        $subject = $this->normalize($subject);
        $ranked = [];
        foreach ($entries as $key => $entry) {
            foreach (array_merge([$entry['label']], $entry['aliases']) as $phrase) {
                $phrase = $this->normalize($phrase);
                if ($phrase !== '' && $subject === $phrase) {
                    $ranked[$key] = $entry;
                    break;
                }
            }
        }
        return $ranked;
    }

    private function normalize(string $value): string
    {
        $value = trim(preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($value)));
        return preg_replace(['/ies$/', '/(?<!s)s$/'], ['y', ''], $value);
    }
}
