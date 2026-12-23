<?php
namespace App\Http\Controllers;
use App\Services\MishalService;
use App\Services\Mishal\WordingSuggestions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
class MishalController extends Controller
{
    public function __construct() { $this->middleware(['auth:web,admin','mfa','throttle:20,1']); }
    private function enabled() { abort_unless(config('mishal.enabled',true),404); }
    public function index() {
        $this->enabled();$model=DB::table('modenadisable')->first();
        return response()->view('user.mishal.index',compact('model'))->header('Cache-Control','private, no-store');
    }
    public function wording(MishalService $service, WordingSuggestions $wording)
    {
        $this->enabled();
        abort_unless($wording->ready(), 404);
        $admin = Auth::guard('admin')->check();
        $destinations = $wording->destinations($service->context($admin ? 'organization' : 'personal'));
        $suggestions = $admin ? DB::table(WordingSuggestions::TABLE)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('id')->paginate(25) : null;
        $operations = WordingSuggestions::OPERATIONS;
        $model = DB::table('modenadisable')->first();

        return response()->view('user.mishal.wording', compact('model', 'destinations', 'suggestions', 'operations'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function suggestWording(Request $request, MishalService $service, WordingSuggestions $wording)
    {
        $this->enabled();
        abort_unless($wording->ready(), 404);
        $data = $request->validate([
            'phrase' => ['required', 'string', 'max:150', 'regex:/[\pL\pN]/u'],
            'destination' => 'required|string|max:100',
            'operation' => 'required|in:'.implode(',', array_keys(WordingSuggestions::OPERATIONS)),
        ]);
        $scope = Auth::guard('admin')->check() ? 'organization' : 'personal';
        $destinations = $wording->destinations($service->context($scope));
        abort_unless(isset($destinations[$data['destination']]), 403);
        if ($service->safetyBoundary($data['phrase']) !== null) {
            return back()->withErrors(['phrase'=>'Choose wording for a read-only register lookup.'])->withInput();
        }
        $saved = $wording->submit($data);

        return redirect()->route('mishal.wording')->with('wording_status',
            $saved ? 'Suggestion submitted for administrator review.' : 'This wording has already been submitted.');
    }

    public function decideWording(int $id, Request $request, MishalService $service, WordingSuggestions $wording)
    {
        $this->enabled();
        abort_unless(Auth::guard('admin')->check() && $wording->ready(), 403);
        $status = $request->validate(['status'=>'required|in:approved,rejected,revoked'])['status'];
        $destinations = $status === 'approved' ? $wording->destinations($service->context('organization')) : [];
        $updated = $wording->decide($id, $status, $destinations);

        return redirect()->route('mishal.wording')->with('wording_status',
            $updated ? 'Suggestion '.$status.'.' : 'This suggestion has changed or its destination is unavailable.');
    }

    public function context(Request $request, MishalService $service) {
        $this->enabled();$input=$request->validate(['scope'=>'nullable|in:personal,organization']);
        $context = $service->context($input['scope'] ?? 'personal');
        $user = Auth::user();
        if ($context['scope'] === 'personal' && $user instanceof \App\User) {
            $key = 'michael.check_in.'.$user->getAuthIdentifier();
            $at = now();
            $current = $request->session()->get($key.'.current');
            if (!$current || substr($current, 0, 10) !== $at->toDateString()) {
                $request->session()->put($key, ['current' => $at->toIso8601String(), 'previous' => $current]);
            }
        }
        return response()->json($context+['recent_tasks'=>app(\App\Services\Mishal\ActionService::class)->recent(),'actions'=>app(\App\Services\Mishal\ActionCatalog::class)->catalog(),'can_organization'=>Auth::guard('admin')->check(),
            'mode'=>$service->mode() === 'local' ? 'local' : 'guided'])->header('Cache-Control','private, no-store');
    }
    public function matches(Request $request, MishalService $service, \App\Services\Mishal\WorkflowGuidance $guidance)
    {
        $this->enabled();
        $input = $request->validate([
            'scope' => 'required|in:personal,organization',
            'module' => 'required|string',
            'timeframe' => ['required', 'regex:/^(today|yesterday|this_week|next_week|this_month|last_month|this_year|last_year|overdue|due_soon|due_now|all|awaiting_response|(?:19|20)[0-9]{2})$/D'],
            'date_basis' => 'required|in:due,record',
            'open_only' => 'required|boolean',
            'as_of' => 'required|date_format:Y-m-d',
            'page' => 'sometimes|integer|min:1',
        ]);
        $input['open_only'] = (bool) $input['open_only'];
        $results = $guidance->dateLookup($input, $service->context($input['scope']), true);

        return response()->view('user.mishal.matches', ['results' => $results])->header('Cache-Control', 'private, no-store');
    }

    public function chat(Request $request, MishalService $service) {
        $this->enabled();$input=$request->validate(['message'=>'required|string|min:1|max:2000','scope'=>'nullable|in:personal,organization','pending_action_id'=>'nullable|uuid','action_version'=>'required_with:pending_action_id|integer|min:1','history'=>'nullable|array|max:8','history.*.role'=>'required|in:user,assistant','history.*.content'=>'required|string|max:2000']);
        $message = trim($input['message']);
        $pending = $input['pending_action_id'] ?? null;
        abort_if(($input['scope'] ?? 'personal') === 'organization' && !Auth::guard('admin')->check(), 403);
        if (!$pending && preg_match('/^(?:hi|hello|hey|good (?:morning|afternoon|evening))[!. ]*$/i', $message)) {
            return response()->json([
                'answer' => 'Hello. What can I help you with?',
                'mode' => 'guided', 'checks' => [], 'sources' => [],
            ])->header('Cache-Control', 'private, no-store');
        }
        $safety = $service->safetyBoundary($message);
        if ($safety !== null) {
            return response()->json($safety)->header('Cache-Control', 'private, no-store');
        }

        // Scope is checked before task intent; conversational text cannot confirm a write.
        $context=$service->context($input['scope']??'personal');
        $catalog=app(\App\Services\Mishal\ActionCatalog::class);
        $actions=app(\App\Services\Mishal\ActionService::class);
        $tool = config('mishal.actions_enabled', true) ? $catalog->intent($message) : null;
        $history = array_map(function ($turn) {
            return array_intersect_key($turn, array_flip(['role', 'content']));
        }, $input['history'] ?? []);
        if (!$pending && !$tool && !$service->isPriorityRequest($message)) {
            $lookup = $service->dateLookupIntent($message, $context, $history);
            if ($lookup !== null) {
                $lookupContext = $context;
                if (!empty($lookup['personal_only'])) {
                    $lookupContext = $service->context('personal');
                    unset($lookup['personal_only']);
                }
                $guidance = app(\App\Services\Mishal\WorkflowGuidance::class)->dateLookup($lookup, $lookupContext);
                return $this->conversationalReply($service, $message, $history, $context, $guidance);
            }
        }
        if (!$pending && !$tool && !$service->isPriorityRequest($message)) {
            $learned = app(WordingSuggestions::class)->answer($message, $context);
            if ($learned !== null) {
                return response()->json($learned + ['proactive_briefing'=>$context['proactive_briefing']])
                    ->header('Cache-Control', 'private, no-store');
            }
        }
        if (!$pending && !$tool && !$service->isPriorityRequest($message)) {
            $count = $service->indexedCount($message, $context);
            if ($count !== null) {
                return $this->conversationalReply($service, $message, $history, $context, $count);
            }
        }
        $productHelp = app(\App\Services\Mishal\ProductHelp::class);
        $navigation = $productHelp->navigation($message, $context);
        if ($navigation !== null && !$service->isPriorityRequest($message)) {
            return $this->conversationalReply($service, $message, $history, $context, $navigation);
        }

        $action = null;
        if ($catalog->isCapabilityQuestion($message)) {
            $available = array_column(array_filter($catalog->catalog(), function ($item) {
                return $item['mode'] === 'execute';
            }), 'label');
            $answer = $available
                ? 'Yes. I can prepare these tasks in cgbod and carry them out after you review and confirm.'
                : 'I can guide you through cgbod workflows. Task execution is unavailable for your account at the moment.';
            if ($pending) $answer .= ' Your current draft is still open.';
            return response()->json(['answer'=>$answer,'mode'=>'guided','checks'=>$available,'sources'=>[]])->header('Cache-Control','private, no-store');
        }
        $document = app(\App\Services\Mishal\DocumentLinks::class)->answer($message, $history);
        if ($document !== null) {
            return response()->json($document)->header('Cache-Control', 'private, no-store');
        }
        if (!$service->isPriorityRequest($message)) {
            $help = $productHelp->answer($message, $context, $history);
            if ($help) {
                return $this->conversationalReply($service, $message, $history, $context, $help);
            }
        }
        if (!$pending && !$service->isPriorityRequest($message)) {
            $guidance = app(\App\Services\Mishal\WorkflowGuidance::class)->answer($message, $context, $request);
            if ($guidance) {
                return $this->conversationalReply($service, $message, $history, $context, $guidance);
            }
        }
        $cancel = $catalog->isCancellation($message);
        if ((!$pending && $cancel) || $catalog->isCancellationAcknowledgment($message)) {
            $answer = $pending
                ? 'A draft is still open in this chat. Select Cancel task or say “cancel task” to discard it.'
                : 'There is no open draft in this chat. To start a new audit plan, say “schedule an audit” and include the department if you know it.';
            return response()->json(['answer'=>$answer,'mode'=>'guided','checks'=>[],'sources'=>[]])->header('Cache-Control','private, no-store');
        }
        $briefing = preg_match('/\b(?:quality and safety|quality[\/ &]+safety) (?:briefing|priorities|follow[- ]?ups?|work)\b/i', $message);
        if ($briefing) {
            return response()->json($service->qualitySafetyBriefing($context))->header('Cache-Control', 'private, no-store');
        }
        if ($service->isPriorityRequest($message)) {
            return $this->conversationalReply($service, $message, $history, $context, $service->priorityBriefing($context));
        }
        $register = $service->registerBriefing($message, $context);
        if ($register) {
            return $this->conversationalReply($service, $message, $history, $context, $register);
        }
        $auditLookup = app(\App\Services\Mishal\AuditHistory::class);
        $dateRevision = $pending && preg_match('/^(?:please )?(?:move|reschedule|change) (?:it|the audit|the date) to /i', $message);
        if ($pending && $cancel) {
            $action = $actions->cancel($pending, $input['action_version']);
        } elseif ($pending && $tool) {
            return response()->json(['answer'=>'Finish or cancel your open draft before starting another task.','mode'=>'guided','checks'=>[],'sources'=>[]])->header('Cache-Control','private, no-store');
        } elseif ($pending && !$auditLookup->matches($message) && ($dateRevision || !$catalog->isQuestion($message))) {
            $action = $actions->update($pending, $input['action_version'], [], $message);
        } elseif (!$pending && $tool) {
            $proposed = [];
            if ($service->mode() !== 'guided' && $catalog->conversationalDraftAllowed($message, $tool)
                && $catalog->allowed($tool) && $catalog->installed()) {
                $intent = $service->chatAnswer($message, $history, $context, null, [$tool])['action_intent'] ?? null;
                $proposed = $intent['parameters'] ?? [];
            }
            $action = $actions->start($tool, $message, $proposed);
        }
        $auditHistory = (!$action || (!$pending && $tool === 'audit.schedule'))
            ? $auditLookup->answer($message) : null;
        if ($action) {
            $answer = $action['state'] === 'cancelled' ? 'Task cancelled. No records were created.'
                : ($action['state'] === 'ready' ? 'Your plan is ready. Review it and use Confirm to carry out this task.' : $action['question']);
            if ($auditHistory && $auditHistory['sources']) {
                $answer = $auditHistory['answer'].' '.$answer;
            }
            $reply = ['answer'=>$answer,'mode'=>'guided','checks'=>[],'sources'=>$auditHistory['sources']??[],'action'=>$action];
            if ($tool === 'audit.schedule') {
                $reply['help_links'] = [['label'=>'Audit scheduling form','url'=>route('audit.schedule.create', [], false)]];
            }
            return response()->json($reply + ['proactive_briefing'=>$context['proactive_briefing']])->header('Cache-Control','private, no-store');
        }
        if ($auditHistory) {
            return $this->conversationalReply($service, $message, $history, $context, $auditHistory);
        }
        // Rebuild trusted context for every request; client-supplied records are never accepted.
        $allowed = [];
        if (!$pending && $service->mode() !== 'guided' && config('mishal.actions_enabled', true) && $catalog->installed()) {
            foreach (array_keys(\App\Services\Mishal\ActionCatalog::TOOLS) as $candidate) {
                if ($catalog->conversationalDraftAllowed($message, $candidate) && $catalog->allowed($candidate)) {
                    $allowed[] = $candidate;
                }
            }
        }
        if (count($allowed) > 1) {
            return response()->json(['answer'=>'Which task would you like me to prepare first?','mode'=>'guided','checks'=>[],'sources'=>[]])
                ->header('Cache-Control','private, no-store');
        }
        $reply = $service->chatAnswer($message, $history, $context, null, $allowed);
        $intent = $reply['action_intent'] ?? null;
        if (!$pending && $intent && in_array($intent['key'], $allowed, true)) {
            $action = $actions->start($intent['key'], $message, $intent['parameters']);
            $reply['action'] = $action;
            $reply['answer'] = $action['state'] === 'ready' ? 'Your draft is ready to review and confirm.' : $action['question'];
        }
        if (!empty($reply['navigation_intent'])) {
            $destination = $productHelp->navigationForKey($reply['navigation_intent'], $context);
            if ($destination && $destination['help_links']) {
                $reply['help_links'] = $destination['help_links'];
            }
        }
        unset($reply['action_intent'], $reply['navigation_intent']);
        return response()->json($reply + ['proactive_briefing'=>$context['proactive_briefing']])->header('Cache-Control','private, no-store');
    }

    private function conversationalReply(MishalService $service, string $message, array $history, array $context, array $grounded)
    {
        $reply = $service->chatAnswer($message, $history, $context, $grounded);
        if (!empty($reply['navigation_unresolved']) && !empty($reply['navigation_intent'])) {
            $destination = app(\App\Services\Mishal\ProductHelp::class)->navigationForKey($reply['navigation_intent'], $context);
            if ($destination && $destination['help_links']) {
                $reply = array_replace($reply, $destination);
            }
        }
        unset($reply['navigation_intent'], $reply['navigation_unresolved']);
        return response()->json($reply + ['proactive_briefing'=>$context['proactive_briefing']])->header('Cache-Control','private, no-store');
    }
}
