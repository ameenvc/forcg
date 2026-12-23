<?php

namespace App\Services\Mishal;

use App\Services\AuditModuleAccess;
use App\Services\EnergyAccess;
use App\Services\RequestPermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class ProductHelp
{
    public function navigation(string $message, array $context): ?array
    {
        $workload = WorkflowGuidance::opportunityStatus($message);
        if ($workload !== null && $workload !== 'open') return null;
        $text = trim($message, " \t\r\n?!.");
        if (preg_match('/^(?:(?:view|open|show me)\s+)?(?:the\s+)?(overdue)\s+corrective actions?(?:\s+(?:list|register))?$/i', $text, $matches)) {
            if (!$this->moduleAvailable('correctiveaction', $context, 'corrective-all-pages')) {
                return $this->reply('Corrective Actions is unavailable with your current access.');
            }
            $overdue = !empty($matches[1]);
            return $this->reply($overdue ? 'Open the overdue Corrective Actions register.' : 'Open the Corrective Actions register.', [], [
                ['label' => $overdue ? 'Overdue corrective actions' : 'Corrective Actions register',
                    'url' => route('corrective.viewlist', $overdue ? ['analysis_scope' => 'overdue'] : [], false)],
            ]);
        }

        if (preg_match('/^(?:open|view)\s+(?:the\s+)?pending mitigation(?:s| actions?)?(?: list)?$/i', $text)) {
            if (!$this->moduleAvailable('riskmanagement', $context, 'risk-all-pages')) {
                return $this->reply('Mitigation actions are unavailable with your current access.');
            }
            return $this->reply('Open the pending mitigation actions list.', [], [
                ['label' => 'Pending mitigation actions', 'url' => route('mitigations.index', ['queue' => 'pending'], false)],
            ]);
        }

        // Keep specific records, work queues and procedure lookups with their existing handlers.
        if (preg_match('/["“]|\b(?:SOP|NCR|CA|MOC|INC|RISK)[-# ]+\d|\bSOP-[a-z0-9-]+|\b(?:policy|procedure)\s+(?:for|on|about)\b|\b(?:overdue|pending|assigned|past due|due soon|due today|highest|since yesterday)\b|\b(?:last|latest|previous|most recent)\b.*\baudit\b/i', $text)) {
            return null;
        }

        $explicit = preg_match('/^\s*(?:please\s+)?(?:(?:can|could)\s+you\s+|how\s+(?:do|can|should)\s+(?:i|we)\s+|where\s+(?:do|can)\s+(?:i|we)\s+)?(?:open|view|see|browse|navigate to|go to|take me to|show(?: me)?|find|access|link to)\b/i', $text);
        if (!$explicit && preg_match('/\b(?:register|list|page|screen)\b/i', $text)) {
            $explicit = preg_match('/^[\pL\pN &-]+(?:register|list|page|screen)$/iu', $text);
        }

        if (!preg_match('/\b(?:how|where|create|approve|submit|schedule|edit|respond|investigate|assign)\b/i', $text)) {
            $subject = preg_replace('/^(?:please\s+)?(?:(?:can|could) you\s+)?(?:open|view|see|browse|navigate to|go to|take me to|show(?: me)?|find|access|link to)\s+/i', '', $text);
            $subject = preg_replace('/^the\s+/i', '', $subject);
            $index = app(RecordIndex::class);
            $entries = $index->entries($context, $this->availableNavigationKeys($context));
            $matches = $index->matches($subject, array_filter($entries, fn ($entry) => in_array($entry['kind'], ['menu', 'master', 'hub'], true)));
            $destinations = array_unique(array_column($matches, 'url'));
            if (count($destinations) === 1) {
                $entry = reset($matches);
                return $this->reply('Open '.$entry['label'].'.', [], [['label'=>'Open '.$entry['label'], 'url'=>$entry['url']]]);
            }
        }

        $modules = config('my_board.modules', []);
        $modules['esg_scoring'] = ['ESG Management', 'user.score'];
        $modules['audit_readiness'] = ['Audit Readiness', 'audit.readiness.index'];
        $matches = $this->matchingModules($text, $modules);
        $directoryRequest = preg_match('/\b(?:all modules|module directory)\b/i', $text);
        $subject = preg_replace('/^(?:the |open |summary (?:of|for) |overview (?:of|for) )|\s+(?:overview|summary|dashboard|module|register|list|screen|page)$/i', '', $text);
        $exactModule = $matches && in_array(max($matches), [strlen($text), strlen(trim($subject))], true);
        if (!$explicit && !$exactModule && !$directoryRequest) {
            return null;
        }
        // Workflow instructions remain with the workflow handler.
        if (preg_match('/\b(?:how|where)\b.*\b(?:add|create|approve|submit|schedule|record|edit|review|close|reopen|respond|investigate|assign|complete)\b/i', $text)
            && !preg_match('/\b(?:register|list|page|screen|queue)\b/i', $text)) {
            return null;
        }

        if (!$matches && preg_match('/\b(?:policy|procedure|sop|threshold|limits?|acceptance criteria)\b/i', $text)) {
            return null;
        }
        if ($directoryRequest || !$matches) {
            return $this->reply($directoryRequest ? 'Open All modules.' : 'Which module or list should I open?', [], [
                ['label' => 'All modules', 'url' => route('user.modules', [], false)],
            ]) + ['navigation_unresolved' => !$directoryRequest];
        }
        if (count($matches) > 1) {
            $names = array_map(fn ($key) => $modules[$key][0], array_keys($matches));
            return $this->reply('Which screen do you want to open: '.implode(' or ', $names).'?');
        }

        $key = array_key_first($matches);
        $name = $modules[$key][0];
        if (!$this->moduleAvailable($key, $context, config('module_directory', [])[$key][0] ?? null)) {
            return $this->reply($name.' is unavailable with your current access.');
        }

        $target = $modules[$key][1];
        $gates = [];
        if ($key === 'hse' && preg_match('/\b(?:overview|dashboard)\b/i', $text)) {
            [$name, $target] = ['HSE overview', 'hseobservation.analysis'];
        } elseif ($key === 'riskmanagement' && preg_match('/\bmitigations?\b/i', $text)) {
            [$name, $target] = ['Mitigation actions', 'mitigations.index'];
        } elseif ($key === 'riskmanagement' && preg_match('/\bmy risks?\b/i', $text)) {
            [$name, $target] = ['My risks', 'risk.mine'];
        } elseif ($key === 'documentmanagement' && preg_match('/\bmaster list\b/i', $text)) {
            [$name, $target] = ['Document master list', 'doc.home'];
        } elseif ($key === 'managementreview' && preg_match('/\bmeetings? and minutes\b/i', $text)) {
            [$name, $target] = ['Meetings and minutes', 'management.meetings'];
        } elseif ($key === 'vendormanagement' && preg_match('/\bapprovals?\b/i', $text)) {
            [$name, $target] = ['Vendor approvals', 'vendor.approvals'];
            $gates = ['review-vendor', 'approve-vendor'];
        }
        if ($gates && !Auth::guard('admin')->check() && !Gate::any($gates)) {
            return $this->reply($name.' is unavailable with your current access.');
        }
        if (!Route::has($target)) {
            return $this->reply('There is no available link for '.$name.'.', [], [
                ['label' => 'All modules', 'url' => route('user.modules', [], false)],
            ]);
        }

        $link = ['label' => 'Open '.$name, 'url' => route($target, [], false)];
        $guidance = app(WorkflowGuidance::class);
        if ($target === 'vendor.approvals') {
            return $guidance->vendorApprovalOverview($link);
        }
        $summary = $guidance->moduleOverview($key, $context, $link);

        return $summary ?? $this->reply('Open '.$name.' using the link below.', [], [$link]);
    }

    public function navigationForKey(string $key, array $context): ?array
    {
        $index = app(RecordIndex::class)->entries($context, $this->availableNavigationKeys($context));
        if (isset($index[$key]) && $index[$key]['kind'] !== 'module') {
            $entry = $index[$key];
            return $this->reply('Open '.$entry['label'].'.', [], [['label'=>'Open '.$entry['label'], 'url'=>$entry['url']]]);
        }
        $name = config('my_board.modules', [])[$key][0] ?? null;
        if (!$name || !in_array($key, $this->availableNavigationKeys($context), true)) {
            return null;
        }
        $route = config('my_board.modules')[$key][1];
        $link = ['label' => 'Open '.$name, 'url' => route($route, [], false)];
        return app(WorkflowGuidance::class)->moduleOverview($key, $context, $link);
    }

    public function availableNavigationKeys(array $context): array
    {
        $directory = config('module_directory', []);
        return array_values(array_filter(array_keys(config('my_board.modules', [])), function ($key) use ($context, $directory) {
            return $this->moduleAvailable($key, $context, $directory[$key][0] ?? null)
                && Route::has(config('my_board.modules')[$key][1]);
        }));
    }

    public function answer(string $message, array $context, array $history): ?array
    {
        if (WorkflowGuidance::opportunityStatus($message) !== null) return null;
        $text = trim($message);
        $catalogue = config('mishal_help', []);
        $workflows = config('mishal_workflows', []);
        $directory = config('module_directory', []);
        $modules = config('my_board.modules', []);
        $modules['esg_scoring'] = ['ESG Management', 'user.score'];
        $modules['audit_readiness'] = ['Audit Readiness', 'audit.readiness.index'];
        $directory['esg_scoring'] = [null, 'See ESG scores, evidence coverage and emissions records.'];
        $directory['audit_readiness'] = [null, 'Assess readiness against the selected standard and track gaps.'];

        if (preg_match('/^(?:help|(?:cg bod|cgbod) help|product help|show (?:me )?help)[?!. ]*$/i', $text)) {
            return $this->reply('Ask about a cgbod screen or workflow using the module name and the task.', [
                'How do I respond to an HSE observation?',
                'How do I raise a change request?',
                'How do I schedule a management review?',
                'Where do I find the Calibration register?',
            ], [['label' => 'All modules', 'url' => route('user.modules', [], false)]]);
        }

        $followUp = preg_match('/^(?:please )?(?:show|send|share|give)(?: me)? (?:the |a )?link[?!. ]*$/i', $text);
        if ($followUp) {
            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? '') === 'user' && ($turn['content'] ?? '') !== $message) {
                    $text = $turn['content'];
                    break;
                }
            }
        }
        $operatorView = preg_match('/\b(?:as (?:a |an )?(?:standard )?operator|user role\s*:\s*(?:standard )?operator)\b/i', $text) === 1;
        $text = preg_replace('/^\s*(?:as (?:a |an )?(?:standard )?operator|user role\s*:\s*(?:standard )?operator)[,;:\s]+/i', '', $text);
        $navigation = preg_match('/^\s*(?:please\s+)?(?:where\b|how\s+(?:do|can|should)\s+(?:i|we)\s+(?:find|open|access|view|see|browse|locate)\b|(?:can|could)\s+(?:you|u)\s+(?:show|take|direct)\s+me\b|(?:show|open|take me to|link to)\s+(?:me\s+)?(?:the\s+)?(?:.+?\s+)?(?:register|page|screen|module)\b)/i', $text);
        $howTo = preg_match('/^\s*(?:please\s+)?(?:how\b|guide me\b|show me how\b|help me\b|steps to\b)/i', $text);
        $definition = preg_match('/^\s*(?:what (?:is|does)\b|explain\b)/i', $text);
        if (!$navigation && !$howTo && !$definition) {
            return null;
        }
        // Hand questions about specific records or populated work queues to their existing workflow handlers.
        if (preg_match('/\b(?:highest|status of|since yesterday)\b|\b(?:NCR|CA|MOC|INC)[-# ]+\d|^\s*(?:(?:can|could)\s+(?:you|u)\s+)?(?:what|which|show|list)\b.*\b(?:overdue|pending|assigned|due soon|due today|past due)\b/i', $text)) {
            return null;
        }

        // Metric limits and safety procedures require the applicable source document.
        if (preg_match('/\b(?:acceptance criteria|permissible limit|mandatory safety|emergency stop|legal limit|safe limit|regulatory threshold|maximum exposure|minimum clearance)\b/i', $text)
            && !preg_match('/\b(?:find|open|view|locate|browse)\b/i', $text)) {
            return null;
        }

        if ($howTo && preg_match('/\b(?:approve\s+or\s+reject|close\s+or\s+reopen|submit\s+or\s+approve|create\s+or\s+revise)\b/i', $text)) {
            return $this->reply('What is the record’s current status, and which action are you trying to take?');
        }

        if ($howTo && preg_match('/\b(?:before\s+or\s+after|running\s+or\s+stopped|start[ -]?up\s+or\s+shut[ -]?down|manual\s+or\s+automatic)\b/i', $text)) {
            return $this->reply('What operating state is the equipment in right now?');
        }

        $matches = $this->matchingModules($text, $modules);
        if (!$matches) {
            return preg_match('/\b(?:cg bod|cgbod)\b/i', $text)
                ? $this->reply('Which cgbod module or screen are you using? Tell me the task and the button or status you see so I can give you the right steps.')
                : null;
        }

        if (count($matches) > 1 && ($howTo || $navigation)) {
            $names = array_map(fn ($key) => $modules[$key][0], array_keys($matches));
            return $this->reply('Which workflow do you mean: '.implode(' or ', $names).'?');
        }
        arsort($matches);
        $key = array_key_first($matches);
        $name = $modules[$key][0];
        $gate = $directory[$key][0] ?? null;
        if (!$this->moduleAvailable($key, $context, $gate)) {
            return $this->reply($name.' is unavailable with your current access. Check All modules or contact your administrator for access.');
        }

        $links = [];
        if (Route::has($modules[$key][1])) {
            $links[] = ['label' => 'Open '.$name, 'url' => route($modules[$key][1], [], false)];
        }
        if ($key === 'hse' && $howTo && preg_match('/\b(?:propose|respond|follow up)\b/i', $text)) {
            return $this->reply('Open the observation in HSE Observations to see the actions available for its current stage.', [
                'Find the observation by its title or reference and open it.',
                'If it is Awaiting actions and you are responsible for it, use Actions → Propose Action.',
                'Enter the proposed response and any supporting evidence requested on the form, then submit it for review.',
            ], $links, true);
        }
        if ($key === 'riskmanagement' && $navigation && preg_match('/\bmy risks?\b/i', $text)) {
            return $this->reply('Open My risks to see risks assigned to you.', [], [
                ['label' => 'My risks', 'url' => route('risk.mine', [], false)],
            ]);
        }
        $workflow = ($howTo || $navigation || $definition) ? $this->findWorkflow($text, $workflows[$key] ?? []) : null;
        if ($workflow !== null) {
            return $this->workflowReply($name, $workflow, $links, $operatorView);
        }
        $create = preg_match('/\b(?:add|create|make|raise|log|file|record|submit|schedule|enter|report\s+(?:an?\s+)?incident|register\s+(?:an?\s+)?(?:new\s+)?(?:vendor|supplier|risk|instrument))\b/i', $text);
        $laterStage = preg_match('/\b(?:approve|reject|reopen|close|delete|edit|reschedule|cancel|investigate|respond to)\b/i', $text);
        if ($create && isset($catalogue[$key]) && !$definition && !$laterStage) {
            if (($operatorView && in_array($key, ['auditmanagement', 'managementreview', 'calibration'], true)) || !$this->canOpenForm($key)) {
                return $this->reply('Your account can open '.$name.' but needs permission for this form.', [], $links);
            }
            [, $target, $steps] = $catalogue[$key];
            if ($target[0] === '/' || Route::has($target)) {
                array_unshift($links, ['label' => $key === 'hse' ? 'Add observation' : 'Open the form', 'url' => $target[0] === '/' ? $target : route($target, [], false)]);
            }
            $answer = $this->reply('Here’s how to do this in '.$name.'.', $steps, $links, true);
            if ($links) {
                $answer['basis'] = $links[0]['label'].' · '.$name;
            }
            return $answer;
        }
        if ($howTo && !$navigation) {
            if (preg_match('/\b(?:use|workflow|workflows|how does)\b/i', $text) && !empty($workflows[$key])) {
                $topics = array_values(array_unique(array_filter(array_column($workflows[$key], 2))));
                return $this->reply($directory[$key][1] ?? 'Choose an action in '.$name.'.',
                    $topics ? ['Ask about '.implode(', ', $topics).'.'] : ['Ask about a specific task or stage.'], $links);
            }
            if (!preg_match('/\b(?:cg bod|cgbod|screen|page|button|register|workflow|approve|reopen|close|submit|edit|reschedule)\b/i', $text)) {
                return null;
            }
            return $this->reply('Which action are you trying to take in '.$name.'? Tell me the page, button or workflow stage you see.', [], $links);
        }
        return $this->reply($navigation ? 'Use the link below to open '.$name.'.' : ($directory[$key][1] ?? 'Open '.$name.' from All modules.'), [], $links);
    }

    public function matchingModules(string $text, ?array $modules = null): array
    {
        $modules = $modules ?? config('my_board.modules', []);
        $catalogue = config('mishal_help', []);
        $aliases = config('mishal_module_aliases', []);
        $feeds = [];
        foreach (config('my_board.sources', []) as $feedKey => $feed) {
            $key = $feed['module'];
            $feeds[$key] = array_merge($feeds[$key] ?? [],
                [$feed['label'] ?? str_replace('_', ' ', $feedKey)], $feed['aliases'] ?? []);
        }
        $hits = [];
        foreach ($modules as $key => $module) {
            $phrases = array_unique(array_merge([$module[0], str_replace('_', ' ', $key)],
                $feeds[$key] ?? [], $catalogue[$key][0] ?? [], $aliases[$key] ?? []));
            foreach ($phrases as $phrase) {
                if (preg_match_all('/(?<![\pL\pN])'.preg_quote($phrase, '/').'(?:s)?(?![\pL\pN])/iu', $text, $occurrences, PREG_OFFSET_CAPTURE)) {
                    foreach ($occurrences[0] as [$matched, $offset]) {
                        $hits[$offset.':'.strlen($matched).':'.$key] = [$key, $offset, strlen($matched)];
                    }
                }
            }
        }

        $matches = [];
        foreach ($hits as [$key, $offset, $length]) {
            foreach ($hits as [$otherKey, $otherOffset, $otherLength]) {
                if ($key !== $otherKey && $otherLength > $length
                    && $otherOffset <= $offset && $otherOffset + $otherLength >= $offset + $length) {
                    continue 2;
                }
            }
            $matches[$key] = max($matches[$key] ?? 0, $length);
        }

        return $matches;
    }

    private function moduleAvailable(string $key, array $context, ?string $gate): bool
    {
        if (in_array($key, ['esg_scoring', 'audit_readiness'], true)) {
            return true;
        }
        if (!in_array($key, array_column($context['modules'], 'key'), true)) {
            return false;
        }
        if (Auth::guard('admin')->check()) {
            return true;
        }

        $permissions = app(RequestPermissions::class);
        return ($gate !== null && $permissions->allows(Auth::user(), $gate)) || $permissions->allows(Auth::user(), 'enable-all');
    }

    private function findWorkflow(string $text, array $workflows): ?array
    {
        foreach ($workflows as $workflow) {
            if (preg_match('/(?<![\pL\pN])(?:'.$workflow[0].')[\pL]*(?![\pL\pN])/iu', $text)) {
                return $workflow;
            }
        }

        return null;
    }

    private function workflowReply(string $name, array $workflow, array $links, bool $operatorView): array
    {
        [, $target, $label, $steps] = $workflow;
        $gates = $workflow[4] ?? [];
        $gateAllowed = fn ($gate) => strpos($gate, 'energy-') === 0
            ? app(EnergyAccess::class)->has($gate)
            : Gate::allows($gate);
        if ($gates && ($operatorView || (!Auth::guard('admin')->check() && !array_filter($gates, $gateAllowed)))) {
            return $this->reply('This screen in '.$name.' requires additional permission. You can still open the module from here.', [], $links);
        }

        if ($target && ($target[0] === '/' || Route::has($target))) {
            $url = $target[0] === '/' ? $target : route($target, [], false);
            $links = array_values(array_filter($links, fn ($link) => $link['url'] !== $url));
            array_unshift($links, compact('label', 'url'));
        }

        $answer = $this->reply('Here are the steps in '.$name.'.', $steps, $links, true);
        $answer['basis'] = $label ?: $name.' register';
        return $answer;
    }

    private function canOpenForm(string $key): bool
    {
        $admin = Auth::guard('admin')->check();
        switch ($key) {
            case 'auditmanagement':
                return app(AuditModuleAccess::class)->schedule();
            case 'managementreview':
                return $admin || Gate::allows('management-review-meeting-controls');
            case 'calibration':
                return Gate::allows('add-calibration');
            default:
                return true;
        }
    }

    private function reply(string $answer, array $steps = [], array $links = [], bool $ordered = false): array
    {
        return ['mode' => 'guided', 'answer' => $answer, 'checks' => $steps, 'sources' => [], 'help_links' => $links, 'ordered_checks' => $ordered];
    }
}
