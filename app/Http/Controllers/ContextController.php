<?php

namespace App\Http\Controllers;


use App\Changecategory;
use App\ContextCrs;
use App\Departments;
use App\Mail\ChangeRequestApproved;
use App\Mail\ChangeRequestReviewed;
use App\Mail\ChangeRequestReviewCompleted;
use App\Mail\ContextClosed;
use App\Mail\ContextCompleted;
use App\Mail\ContextNeedMoreAction;
use App\Mail\NewChangeRequestRaised;
use App\Mail\NewOhsRiskAdded;
use App\ModenaDisable;
use App\Services\ContextAccess;
use App\Services\ContextFields;
use App\Services\ContextIssueLinks;
use App\Services\ContextRegister;
use App\Services\ContextReport;
use App\Services\ContextReview;
use App\Services\ModuleRecordVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;

class ContextController extends Controller
{
    private $issueLinks;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(ContextIssueLinks $issueLinks)
    {
        $this->issueLinks = $issueLinks;
        $this->middleware(['auth:web,admin', 'mfa']);
        $this->middleware(function (Request $request, $next) {
            $access = app(ContextAccess::class);
            if ($this->isChangeLogRequest($request)) {
                abort_unless((int) (ModenaDisable::first()->change_log ?? 0) === 1 && $access->viewChanges(), 403);
            } else {
                abort_unless((int) ModenaDisable::value('contextmanagement') === 1 && $access->view(), 403);
            }

            return $next($request);
        });
    }

    protected function isChangeLogRequest(Request $request): bool
    {
        return $request->route('kind') === 'changes';
    }

    public function issuereg(Request $request)
    {
        if ($request->header('X-Context-Register') !== 'issues') {
            app(\App\Services\PageLoadCounter::class)->record('contextmanagement');
        }

        return $this->register('issues', $request);
    }

    public function view(Request $request)
    {
        return redirect()->route('user.context.index', $request->only('type'));
    }

    public function interestparty(Request $request)
    {
        return $this->register('parties', $request);
    }

    public function changelogreg(Request $request)
    {
        if ($request->filled('crid') && is_string($request->input('crid'))) {
            $change = ContextCrs::where('crid', $request->input('crid'))->firstOrFail();

            return redirect(ContextRegister::recordUrl('changes', $change->id));
        }

        return $this->register('changes', $request);
    }

    private function register(string $kind, Request $request)
    {
        $register = app(ContextRegister::class);
        $requestedLimit = $request->input('limit', 25);
        $limit = is_scalar($requestedLimit) ? (int) $requestedLimit : 25;
        $rows = $register->query($kind, $request)->paginate(in_array($limit, [10, 25, 50, 100], true) ? $limit : 25);
        $rows->appends($request->except('page'));

        $data = [
            'kind' => $kind,
            'rows' => $rows,
            'register' => $register,
            'options' => $register->options($kind),
            'categories' => $kind === 'changes' ? Changecategory::pluck('category', 'id') : collect(),
            'access' => app(ContextAccess::class),
        ];

        if ($kind === 'parties') {
            $fields = ['id', 'Cid', 'accountability'];
            if (Schema::hasColumn('context_partiesreqs', 'applicability')) {
                $fields[] = 'applicability';
            }
            if (Schema::hasColumn('context_partiesreqs', 'next_review_on')) {
                $fields[] = 'next_review_on';
            }
            $data['partyRequirements'] = DB::table('context_partiesreqs')
                ->whereIn('Cid', $rows->pluck('Cid'))
                ->orderBy('id')
                ->get($fields)
                ->groupBy('Cid');
        }

        if ($request->header('X-Context-Register') === $kind) {
            return response()->view('user.context.register-content', $data)
                ->header('Cache-Control', 'private, no-store');
        }

        if ($kind === 'issues' || $kind === 'parties') {
            $data['typeTabs'] = $kind === 'issues'
                ? ['' => 'All issues'] + $data['options']['type'][1]->all()
                : ['' => 'All'] + ContextRegister::PARTY_TYPES;
            $data['typeCounts'] = $register->typeCounts($kind, array_keys(array_slice($data['typeTabs'], 1, null, true)));
        }

        return view('user.context.register', $data + ['model' => ModenaDisable::first()]);
    }

    public function analysis()
    {
        return view('user.context.analysis', [
            'kind' => 'analysis',
            'charts' => [],
            'contextPriorities' => $this->contextPriorities(),
            'model' => ModenaDisable::first(),
        ]);
    }

    private function contextPriorities(): array
    {
        $register = app(ContextRegister::class);
        $priorities = [];
        foreach (['issues' => 'Issues', 'parties' => 'Interested parties'] as $kind => $label) {
            $options = array_intersect_key($register->options($kind), array_flip(['review', 'requirements', 'significance']));
            foreach ($options as $field => [, $choices]) {
                foreach ($choices as $value => $description) {
                    if (!in_array($value, ['overdue', 'due-soon', 'unscheduled', 'missing', 'High'], true)) {
                        continue;
                    }
                    $filter = [$field => $value];
                    $priorities[$label][] = [
                        'label' => $value === 'High' ? 'High significance' : $description,
                        'count' => $register->query($kind, Request::create('/', 'GET', $filter))->reorder()->count(),
                        'url' => route(ContextRegister::PAGES[$kind][1], $filter),
                        'overdue' => $value === 'overdue',
                    ];
                }
            }
        }

        return $priorities;
    }

    public function reviewRecord(string $subject, int $id)
    {
        $record = $this->reviewSubject($subject, $id);
        $kind = $subject === 'issues' ? 'issues' : 'parties';
        $parent = $kind === 'issues' ? $id : (int) $record->Cid;
        return $this->form($kind, $kind === 'issues' ? 'Review issue' : 'Review requirement',
            route('user.context.save-record-review', [$subject, $id]), app(ContextFields::class)->review(),
            $this->recordData($kind, $parent) + [
                'hidden' => ['_record_version' => $this->contextReviewVersion($subject, $record)],
                'values' => ['next_review_on' => $record->next_review_on],
                'reviewSubject' => $kind === 'parties' ? $record->reqip : null,
                'submit' => 'Save review',
            ]);
    }

    public function saveRecordReview(Request $request, string $subject, int $id)
    {
        $this->reviewSubject($subject, $id);
        $data = $this->validated($request, app(ContextFields::class)->review());
        $token = $request->validate(['_record_version' => 'required|string'])['_record_version'];

        $record = DB::transaction(function () use ($subject, $id, $data, $token) {
            $record = $this->reviewSubject($subject, $id, true);
            abort_unless(hash_equals($this->contextReviewVersion($subject, $record), $token), 409, 'This record changed after the review was opened.');
            $now = now();
            $updates = ['next_review_on' => $data['next_review_on']];
            if ($subject === 'requirements') {
                $updates['reviewed_at'] = $this->now();
            } else {
                $updates['updated_at'] = $this->now();
            }
            DB::table(ContextReview::TABLES[$subject])->where('id', $id)->update($updates);
            DB::table('context_record_reviews')->insert($data + [
                'record_type' => $subject, 'record_id' => $id,
                'reviewer' => (string) (Auth::user()->name ?: Auth::user()->email),
                'reviewed_at' => $now,
            ]);
            return $record;
        });

        return $this->saved($subject === 'issues' ? 'issues' : 'parties',
            $subject === 'issues' ? $id : (int) $record->Cid, 'Review recorded and next review scheduled.');
    }

    private function contextReviewVersion(string $subject, $record): string
    {
        $latest = DB::table('context_record_reviews')->where('record_type', $subject)
            ->where('record_id', $record->id)->max('id');

        return app(ModuleRecordVersion::class)->token((array) $record + ['_last_review_id' => $latest]);
    }

    private function reviewSubject(string $subject, int $id, bool $lock = false)
    {
        abort_unless(app(ContextAccess::class)->representative(), 403);
        abort_unless(isset(ContextReview::TABLES[$subject]) && app(ContextReview::class)->ready(), 404);
        $query = DB::table(ContextReview::TABLES[$subject])->where('id', $id);
        $record = $lock ? $query->lockForUpdate()->first() : $query->first();
        abort_unless($record, 404);
        if ($subject === 'requirements') {
            abort_unless(DB::table('context_parties')->where('Cid', $record->Cid)->exists(), 404);
        }

        return $record;
    }

    public function changeAnalysis()
    {
        $register = app(ContextRegister::class);

        return view('user.context.analysis', [
            'kind' => 'change-analysis',
            'totals' => ['changes' => ContextCrs::count()],
            'charts' => [
                'category' => ['Change requests by category', $register->categoryBreakdown(), Changecategory::pluck('category', 'id')],
                'status' => ['Change requests by status', $register->breakdown('status'), collect()],
                'department' => ['Change requests by department', $register->breakdown('department'), Departments::pluck('departmentname', 'id')],
            ],
            'model' => ModenaDisable::first(),
        ]);
    }

    public function legacyAction(int $id)
    {
        return redirect()->route('change-log.closure', $id);
    }

    public function legacyProgress(string $progress, int $id)
    {
        return redirect(ContextRegister::recordUrl('changes', $id));
    }

    public function record(string $kind, int $id, Request $request)
    {
        $data = $this->recordData($kind, $id);
        if ($request->boolean('preview')) {
            return view('user.context.preview', $data);
        }

        return view('user.context.detail', $data + [
            'displayReference' => app(ContextRegister::class)->registerReference($kind, $data['record']),
        ]);
    }

    private function recordData(string $kind, int $id): array
    {
        $record = app(ContextReport::class)->find($kind, $id);

        return [
            'kind' => $kind,
            'record' => $record,
            'recordId' => $id,
            'report' => app(ContextReport::class)->present($kind, $record),
            'access' => app(ContextAccess::class),
            'model' => ModenaDisable::first(),
        ];
    }

    public function export(string $kind, string $format, Request $request)
    {
        $query = app(ContextRegister::class)->query($kind, $request);
        if ($request->filled('record')) {
            $id = $request->validate(['record' => 'required|integer|min:1'])['record'];
            $query->where($kind === 'parties' ? 'Cid' : 'id', $id);
        }
        $records = $query->get();
        abort_if($request->filled('record') && $records->isEmpty(), 404);

        return app(ContextReport::class)->export($kind, $format, $records);
    }

    public function attachment(int $id, Request $request)
    {
        $change = ContextCrs::findOrFail($id);
        $path = app(ContextReport::class)->attachmentPath($change->file);
        abort_unless($path, 404);
        $name = app(ContextReport::class)->attachmentName($change->file);
        $mime = mime_content_type($path);
        if ($request->boolean('preview') && in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif'], true)) {
            return response()->file($path, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff']);
        }

        return response()->download($path, $name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function removeAttachment(int $id)
    {
        $change = $this->requireChange($id, 'edit');
        // Legacy attachments may be referenced by more than one record.
        DB::table('context_crs')->where('id', $id)->where('file', $change->file)->update(['file' => null]);

        return redirect(ContextRegister::recordUrl('changes', $id))
            ->with('msg', 'Attachment removed.');
    }

    public function show($id): JsonResponse
    {
        return response()->json([
            'success' => true,
            'id' => $id,
            'view' => view('user.context.legacy-preview', $this->recordData('changes', (int) $id))->render(),
        ]);
    }

    public function addissue()
    {
        $fields = app(ContextFields::class);

        return $this->form('issues', 'Add issue', '/user/context/insertissue', $this->issueSections($fields, true), [
            'chipFields' => ['type', 'bias', 'significance'],
            'fieldGuidance' => $fields->addIssueGuidance(),
        ]);
    }

    public function insertissue(Request $request)
    {
        $type = $request->input('type');
        if (is_array($type) && count($type) === 1) {
            $request->merge(['type' => reset($type)]);
        }
        $fields = app(ContextFields::class);
        $linkKeys = array_keys($this->issueLinks->fields($fields));
        $data = $this->validated($request, $this->issueSections($fields, true));
        $links = Arr::only($data, $linkKeys);
        $data = Arr::except($data, $linkKeys);
        $data['type'] = isset($data['type']) ? [$data['type']] : [];
        $data = $this->lists($data, ['type', 'purpose']);
        $data['created_at'] = $this->now();
        $data['posted_by'] = Auth::user()->employeeid;
        $id = DB::transaction(function () use ($data, $links) {
            $latest = DB::table('context_issues')->where('issue', $data['issue'] ?? null)->orderByDesc('id')->lockForUpdate()->first();
            $data['count'] = (int) ($latest->count ?? 0) + 1;
            $id = DB::table('context_issues')->insertGetId($data);
            $this->issueLinks->sync($id, $links);
            $this->audit('Added context issue '.$id);

            return $id;
        });

        return $this->saved('issues', $id, 'Issue added.');
    }

    public function issueLinksForm(int $id)
    {
        abort_unless(app(ContextAccess::class)->issueEditor(), 403);
        $fields = $this->issueLinks->fields(app(ContextFields::class));
        abort_unless($fields, 403);
        $data = $this->recordData('issues', $id);
        $current = $this->issueLinks->selections($id);

        return $this->form('issues', 'Link risks and opportunities', route('user.context.save-issue-links', $id),
            ['Linked items' => $fields], $data + [
                'hidden' => ['_record_version' => app(ModuleRecordVersion::class)->token((array) $data['record'] + $current)],
                'values' => $current,
                'submit' => 'Save links',
            ]);
    }

    public function saveIssueLinks(Request $request, int $id)
    {
        abort_unless(app(ContextAccess::class)->issueEditor(), 403);
        $fields = $this->issueLinks->fields(app(ContextFields::class));
        abort_unless($fields, 403);
        $data = $this->validated($request, [$fields]);
        $token = $request->validate(['_record_version' => 'required|string'])['_record_version'];
        DB::transaction(function () use ($id, $data, $token) {
            $record = DB::table('context_issues')->where('id', $id)->lockForUpdate()->first();
            abort_unless($record, 404);
            $this->verifyVersion((array) $record + $this->issueLinks->selections($id), $token);
            $this->issueLinks->sync($id, $data);
            DB::table('context_issues')->where('id', $id)->update(['updated_at' => $this->now()]);
            $this->audit('Updated linked risks and opportunities for issue '.$id);
        });

        return $this->saved('issues', $id, 'Linked risks and opportunities saved.');
    }

    private function issueSections(ContextFields $fields, bool $singleType = false): array
    {
        $sections = $fields->issue($singleType);
        $links = $this->issueLinks->fields($fields);
        if ($links) {
            $sections['Linked Items'] = $links;
        }

        return $sections;
    }

    public function addparty()
    {
        return $this->form('parties', 'Add interested party', '/user/context/insertparty', app(ContextFields::class)->party(), [
            'repeater' => app(ContextFields::class)->requirement(), 'repeaterTitle' => 'Requirements', 'repeaterLabel' => 'Requirement',
        ]);
    }

    public function insertparty(Request $request)
    {
        $fields = app(ContextFields::class);
        $party = $this->validated($request, $fields->party());
        $requirements = $this->rows($request, $fields->requirement(), false);
        $id = DB::transaction(function () use ($party, $requirements) {
            $latest = DB::table('context_parties')->whereRaw('TRIM(type) = ?', [$party['type']])->orderByDesc('Cid')->lockForUpdate()->first();
            $count = (int) ($latest->count ?? 0) + 1;
            $id = DB::table('context_parties')->insertGetId($party + [
                'count' => $count,
                'partyid' => strtoupper(substr($party['type'], 0, 3)).$count,
                'created_at' => $this->now(),
                'posted_by' => Auth::user()->employeeid,
            ], 'Cid');
            $this->addRequirements($id, $party['intr_party'] ?? null, $requirements, 0);

            return $id;
        });
        $this->audit('Added interested party '.$id);

        return $this->saved('parties', $id, 'Interested party added.');
    }

    public function addmoreparty(Request $request)
    {
        $id = $this->queryId($request);
        $data = $this->recordData('parties', $id);

        return $this->form('parties', 'Add requirements', '/user/context/insertmoreparty', [], $data + [
            'hidden' => ['Cid' => $id],
            'repeater' => app(ContextFields::class)->requirement(), 'repeaterTitle' => 'Requirements', 'repeaterLabel' => 'Requirement',
        ]);
    }

    public function insertmoreparty(Request $request)
    {
        $id = $request->validate(['Cid' => 'required|integer|min:1'])['Cid'];
        $requirements = $this->rows($request, app(ContextFields::class)->requirement(), true);
        DB::transaction(function () use ($id, $requirements) {
            $party = DB::table('context_parties')->where('Cid', $id)->lockForUpdate()->first();
            abort_unless($party, 404);
            $number = DB::table('context_partiesreqs')->where('Cid', $id)->pluck('reqid')->map(function ($value) {
                return (int) $value;
            })->max();
            $this->addRequirements($id, $party->intr_party, $requirements, (int) $number);
        });
        $this->audit('Added requirements to interested party '.$id);

        return $this->saved('parties', $id, 'Requirements added.');
    }

    private function addRequirements(int $id, $name, array $requirements, int $number): void
    {
        foreach ($requirements as $requirement) {
            DB::table('context_partiesreqs')->insert($requirement + [
                'Cid' => $id, 'intr_party' => $name, 'reqid' => ++$number,
                'created_at' => $this->now(), 'posted_by' => Auth::user()->employeeid,
            ]);
        }
    }

    public function changelog()
    {
        return $this->form('changes', 'Raise change request', route('change-log.create'), app(ContextFields::class)->change('create'));
    }

    public function insertrequest(Request $request)
    {
        $actor = app(ContextAccess::class)->user() ?? Auth::user();
        $data = $this->validated($request, app(ContextFields::class)->change('create'));
        $this->independent($actor->id, $data['rev_authority'], $data['appr_authority']);
        $upload = $data['file'] ?? null;
        $data = $this->changeValues($data);
        $file = $this->storeAttachment($upload);
        $data += ['created_at' => $this->now(), 'initiator' => $actor->id, 'postedby' => $actor->employeeid];
        $data['file'] = $file;
        try {
            $id = ContextCrs::insertWithReference($data);
        } catch (\Throwable $exception) {
            if ($file) {
                Storage::disk('local')->delete('context-files/'.$file);
            }
            throw $exception;
        }
        $change = ContextCrs::with(ContextRegister::RELATIONS)->findOrFail($id);
        $this->audit('Raised change request '.$change->crid);
        $this->notify($change, NewChangeRequestRaised::class, [$change->departmentDetails->hod ?? null, $change->reviewer->email ?? null]);

        return $this->saved('changes', $id, 'Change request raised.');
    }

    public function adds(Request $request)
    {
        return $this->decisionForm($this->queryId($request), 'review');
    }

    public function addsapprove(Request $request)
    {
        return $this->decisionForm($this->queryId($request), 'approve');
    }

    private function decisionForm(int $id, string $action)
    {
        $change = $this->requireChange($id, $action);
        $data = $this->recordData('changes', $id);
        $source = $action === 'review' ? $change->correctiveDetails : null;
        $suggestion = $source
            ? 'Change raised as part of corrective action '.$source->issueid.'. Review the linked corrective action to confirm which process changes are needed.'
            : null;

        return $this->form('changes', $action === 'review' ? 'Review change request' : 'Approve change request', route('change-log.'.$action),
            $this->decisionFields($action, $change), $data + [
                'hidden' => ['id' => $id, '_record_version' => app(ModuleRecordVersion::class)->token($change)],
                'values' => $change->getAttributes(), 'showOverview' => true, 'suggestion' => $suggestion,
                'submit' => 'Record decision',
            ]);
    }

    public function updatechangereq(Request $request)
    {
        return $this->decision($request, 'review');
    }

    public function updateapprove(Request $request)
    {
        return $this->decision($request, 'approve');
    }

    private function decision(Request $request, string $action)
    {
        $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
        $change = $this->requireChange($id, $action);
        $actor = app(ContextAccess::class)->user();
        $review = $action === 'review';
        $this->verifyVersion($change, $request->input('_record_version'));
        $data = $this->validated($request, $this->decisionFields($action, $change));
        if ($review) {
            $this->independent($change->initiator, $actor->id, $data['appr_authority']);
        }
        $accepted = (int) $data['question'] === 2;
        $data = $this->changeValues($data);
        $data['status'] = $accepted ? ($review ? 'Reviewed' : 'Approved') : 'Rejected';
        $data[$review ? 'reviewed_by' : 'approved_by'] = $actor->id;
        $data['reviewed_at'] = $this->now();
        $this->updateStage($change, $data);
        $updated = ContextCrs::with(ContextRegister::RELATIONS)->findOrFail($id);
        $this->audit('Recorded '.$action.' decision on '.$updated->crid.' as '.$updated->status);

        if ($accepted && $review) {
            $recipients = DB::table('representatives')->pluck('email')->push($updated->postedByDetails->email ?? null);
            $this->notify($updated, ChangeRequestReviewCompleted::class, $recipients);
            $this->notify($updated, ChangeRequestReviewed::class, [$updated->approver->email ?? null]);
        } elseif ($accepted) {
            $this->notify($updated, ChangeRequestApproved::class, [$updated->postedByDetails->email ?? null, $updated->departmentDetails->hod ?? null]);
        }

        return $this->saved('changes', $id, $review ? 'Review decision recorded.' : 'Approval decision recorded.');
    }

    private function decisionFields(string $action, ContextCrs $change): array
    {
        $fields = app(ContextFields::class);

        return $fields->retainSelections($fields->change($action, $change), $change->getAttributes(), ['department', 'priority', 'category']);
    }

    public function editreq_issues(Request $request)
    {
        abort_unless(app(ContextAccess::class)->issueEditor(), 403);

        return $this->editForm($request, 'issues', 'Edit issue', '/user/context/editrequest_issues');
    }

    public function editreq_party(Request $request)
    {
        abort_unless(app(ContextAccess::class)->representative(), 403);

        return $this->editForm($request, 'parties', 'Edit requirement', '/user/context/editrequest_party');
    }

    public function editreq_cr(Request $request)
    {
        abort_unless(app(ContextAccess::class)->representative(), 403);

        return $this->editForm($request, 'changes', 'Edit change request', route('change-log.edit'));
    }

    public function editrequest_issues(Request $request)
    {
        abort_unless(app(ContextAccess::class)->issueEditor(), 403);

        return $this->editRecords($request, 'issues');
    }

    public function editrequest_party(Request $request)
    {
        abort_unless(app(ContextAccess::class)->representative(), 403);

        return $this->editRecords($request, 'parties');
    }

    public function editrequest_cr(Request $request)
    {
        abort_unless(app(ContextAccess::class)->representative(), 403);

        return $this->editRecords($request, 'changes');
    }

    private function editForm(Request $request, string $kind, string $title, string $path)
    {
        $value = $request->input('val');
        abort_unless(is_string($value), 404);
        $ids = array_unique(explode(',', $value));
        abort_if(count($ids) > 100, 422, 'Select up to 100 records.');
        $items = [];
        foreach ($ids as $id) {
            abort_unless(ctype_digit($id) && (int) $id > 0, 404);
            $items[$id] = $this->editable($kind, (int) $id);
        }

        $first = reset($items);
        $recordId = $kind === 'parties' ? $first['parent'] : (int) key($items);

        return $this->form($kind, $title, $path, [], (count($items) === 1 ? $this->recordData($kind, $recordId) : []) + [
            'items' => $items, 'chipFields' => $kind === 'issues' ? ['significance'] : [],
        ]);
    }

    private function editable(string $kind, int $id): array
    {
        $fields = app(ContextFields::class);
        $report = app(ContextReport::class);
        $register = app(ContextRegister::class);
        if ($kind === 'parties') {
            $record = DB::table('context_partiesreqs')->find($id);
            abort_unless($record, 404);
            $party = $report->find('parties', $record->Cid);
            $reference = $register->reference($kind, $party).'/'.($record->reqid ?: $id);

            return ['sections' => ['Requirement details' => $fields->requirement()], 'values' => (array) $record, 'title' => $reference, 'parent' => $party->Cid, 'version' => app(ModuleRecordVersion::class)->token($record)];
        }
        $record = $report->find($kind, $id);
        $values = $kind === 'changes' ? $record->getAttributes() : (array) $record;
        if ($kind === 'changes') {
            $values['severity'] = $record->severities_id;
        }
        $sections = $fields->retainSelections($kind === 'changes' ? $fields->change('edit', $record) : $this->issueSections($fields), $values);
        $versionData = $record;
        if ($kind === 'issues') {
            $selectedLinks = $this->issueLinks->selections($id);
            $versionData = $values + $selectedLinks;
            $values += $selectedLinks;
        }

        return [
            'sections' => $sections,
            'values' => $values, 'title' => $register->reference($kind, $record),
            'version' => app(ModuleRecordVersion::class)->token($versionData),
            'attachment' => $kind === 'changes' ? $report->attachmentName($record->file) : null,
        ];
    }

    private function editRecords(Request $request, string $kind)
    {
        $ids = array_keys($request->validate(['records' => 'required|array|min:1|max:100'])['records']);
        $updates = [];
        $items = [];
        foreach ($ids as $id) {
            abort_unless(ctype_digit((string) $id) && (int) $id > 0, 404);
            $item = $this->editable($kind, (int) $id);
            $validated = $this->validated($request, $item['sections'], 'records.'.$id.'.');
            $updates[$id] = $validated['records'][$id] ?? [];
            $items[$id] = $item;
        }

        $table = ['issues' => 'context_issues', 'parties' => 'context_partiesreqs', 'changes' => 'context_crs'][$kind];
        $files = [];
        $versions = $request->input('_record_versions', []);
        $linkKeys = $kind === 'issues' ? array_keys($this->issueLinks->fields(app(ContextFields::class))) : [];
        ksort($updates, SORT_NUMERIC);
        try {
            DB::transaction(function () use ($kind, $updates, $table, $versions, $linkKeys, &$files) {
                foreach ($updates as $id => $data) {
                    $locked = DB::table($table)->where('id', $id)->lockForUpdate()->first();
                    abort_unless($locked, 404);
                    $versionData = $kind === 'issues' ? (array) $locked + $this->issueLinks->selections((int) $id) : $locked;
                    $this->verifyVersion($versionData, is_array($versions) ? ($versions[$id] ?? null) : $versions);
                    if ($kind === 'changes') {
                        if ((string) ($data['rev_authority'] ?? '') !== (string) $locked->rev_authority || (string) ($data['appr_authority'] ?? '') !== (string) $locked->appr_authority) {
                            $this->independent($locked->initiator, $data['rev_authority'] ?? null, $data['appr_authority'] ?? null, 'records.'.$id.'.');
                        }
                        $newFile = $this->storeAttachment($data['file'] ?? null);
                        $data = $this->changeValues($data);
                        if ($newFile) {
                            $files[] = $newFile;
                            $data['file'] = $newFile;
                        }
                    } elseif ($kind === 'issues') {
                        $this->issueLinks->sync((int) $id, Arr::only($data, $linkKeys), 'records.'.$id.'.');
                        $data = Arr::except($data, $linkKeys);
                        $data = $this->lists($data, ['type', 'purpose']);
                    }
                    if ($kind !== 'parties') {
                        $data['updated_at'] = $this->now();
                    }
                    DB::table($table)->where('id', $id)->update($data);
                    $this->audit('Updated '.$kind.' record '.$id);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($files as $file) {
                Storage::disk('local')->delete('context-files/'.$file);
            }
            throw $exception;
        }

        $id = count($ids) === 1 ? reset($ids) : null;

        return $this->saved($kind, $kind === 'parties' && $id ? $items[$id]['parent'] : $id, 'Changes saved.');
    }

    public function delete(Request $request)
    {
        abort_unless(app(ContextAccess::class)->issueEditor(), 403);

        $id = $this->queryId($request);
        DB::transaction(function () use ($id) {
            abort_unless(DB::table('context_issues')->where('id', $id)->delete(), 404);
            $this->issueLinks->removeForIssues([$id]);
            $this->audit('Removed issues record '.$id);
        });

        return $this->saved('issues', null, 'Record removed.');
    }

    public function deleteSelectedIssues(Request $request)
    {
        abort_unless(app(ContextAccess::class)->issueEditor(), 403);

        $ids = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer|min:1|distinct',
        ])['ids'];
        $count = count($ids);

        DB::transaction(function () use ($ids, $count) {
            if (DB::table('context_issues')->whereIn('id', $ids)->delete() !== $count) {
                throw ValidationException::withMessages([
                    'ids' => 'One or more selected issues are no longer available. Select the issues again.',
                ]);
            }

            $this->issueLinks->removeForIssues($ids);
            foreach ($ids as $id) {
                $this->audit('Removed issues record '.$id);
            }
        });

        $filters = $request->only(['q', 'type', 'purpose', 'bias', 'accountability', 'status', 'significance', 'review', 'sort', 'direction', 'limit']);
        $message = $count === 1 ? 'Issue deleted.' : $count.' issues deleted.';

        return redirect()->route('user.context.overview', $filters)->with('msg', $message);
    }

    public function deleteparty(Request $request)
    {
        abort_unless(app(ContextAccess::class)->representative(), 403);
        $requirement = DB::table('context_partiesreqs')->find($this->queryId($request));
        abort_unless($requirement, 404);

        return $this->deleteRecord($request, 'parties', 'context_partiesreqs', $requirement->Cid);
    }

    public function deletecr(Request $request)
    {
        $this->requireChange($this->queryId($request), 'delete');

        return $this->deleteRecord($request, 'changes', 'context_crs');
    }

    private function deleteRecord(Request $request, string $kind, string $table, ?int $parent = null)
    {
        $id = $this->queryId($request);
        abort_unless(DB::table($table)->where('id', $id)->delete(), 404);
        $this->audit('Removed '.$kind.' record '.$id);

        return $this->saved($kind, $parent, 'Record removed.');
    }

    public function closurereview(int $id)
    {
        $this->requireChange($id, 'close');

        return view('user.context.closure-review', $this->recordData('changes', $id));
    }

    public function needMoreAction(int $id)
    {
        $change = $this->requireChange($id, 'close');

        return $this->form('changes', 'Request more action', route('change-log.request-follow-up'), app(ContextFields::class)->followUp(), $this->recordData('changes', $id) + [
            'hidden' => ['id' => $id, '_record_version' => app(ModuleRecordVersion::class)->token($change)], 'submit' => 'Request more action',
        ]);
    }

    public function closure(Request $request)
    {
        $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
        $change = $this->requireChange($id, 'close');
        $this->verifyVersion($change, $request->input('_record_version'));
        $data = $this->validated($request, app(ContextFields::class)->followUp());
        $data['status'] = $data['action_status'] === 'Not Started-0%' ? 'Not Started' : 'Partially Completed';
        $data['reviewed_at'] = $this->now();
        $this->updateStage($change, $data);
        $current = ContextCrs::with(ContextRegister::RELATIONS)->findOrFail($id);
        $this->audit('Requested more work on '.$current->crid);
        $this->notify($current, ContextNeedMoreAction::class, [$current->departmentDetails->hod ?? null, Auth::user()->email]);

        return $this->saved('changes', $id, 'Further action requested.');
    }

    public function closed(int $id)
    {
        $change = $this->requireChange($id, 'close');
        $this->updateStage($change, [
            'status' => 'Closed', 'reviewed_at' => $this->now(), 'closed_by' => app(ContextAccess::class)->user()->id,
        ]);
        $this->audit('Closed change request '.$change->crid);
        $change->loadMissing(ContextRegister::RELATIONS);
        $this->notify($change, ContextClosed::class, [$change->departmentDetails->hod ?? null, Auth::user()->email]);

        return $this->saved('changes', $id, 'Change request closed.');
    }

    public function hundred(int $id)
    {
        return $this->progress($id, 'Completed-100%', 'Completed');
    }

    public function five(int $id)
    {
        return $this->progress($id, 'Partially Completed-50%', 'Partially Completed');
    }

    public function two(int $id)
    {
        return $this->progress($id, 'Progress-25%', 'Partially Completed');
    }

    public function zero(int $id)
    {
        return $this->progress($id, 'Not Started-0%', 'Not Started');
    }

    private function progress(int $id, string $progress, string $status)
    {
        $change = $this->requireChange($id, 'progress');
        $this->updateStage($change, ['action_status' => $progress, 'status' => $status]);
        $this->audit('Updated progress on '.$change->crid.' to '.$progress);
        if ($status === 'Completed') {
            $change->loadMissing(ContextRegister::RELATIONS);
            $this->notify($change, ContextCompleted::class, [
                $change->departmentDetails->hod ?? null, $change->approver->email ?? null, $change->reviewer->email ?? null,
            ]);
        }

        return $this->saved('changes', $id, 'Action progress updated.');
    }

    public function addohsrisk(int $id, string $crid)
    {
        return $this->linkedForm($id, $crid, 'ohs');
    }

    public function addenvaspect(int $id, string $crid)
    {
        return $this->linkedForm($id, $crid, 'environment');
    }

    private function linkedForm(int $id, string $reference, string $kind)
    {
        $change = $this->requireChange($id, 'link');
        abort_unless((string) ($change->crid ?: $id) === $reference, 404);
        $fields = app(ContextFields::class);
        $ohs = $kind === 'ohs';

        return $this->form('changes', $ohs ? 'Add health and safety risks' : 'Add environmental aspects',
            route($ohs ? 'change-log.link.ohs.store' : 'change-log.link.environment.store'),
            $fields->linked($kind), $this->recordData('changes', $id) + [
                'hidden' => ['context_id' => $id], 'repeater' => $fields->linkedRows($kind),
                'repeaterTitle' => $ohs ? 'Health and safety risks' : 'Environmental aspects',
                'repeaterLabel' => $ohs ? 'Risk' : 'Aspect', 'ratingGuides' => !$ohs,
            ]);
    }

    public function insertchlogohsrisk(Request $request)
    {
        return $this->insertLinked($request, 'ohs');
    }

    public function insertchlogenvaspt(Request $request)
    {
        return $this->insertLinked($request, 'environment');
    }

    private function insertLinked(Request $request, string $kind)
    {
        $id = $request->validate(['context_id' => 'required|integer|min:1'])['context_id'];
        $this->requireChange($id, 'link');
        $fields = app(ContextFields::class);
        $activity = $this->validated($request, $fields->linked($kind));
        $rows = $this->rows($request, $fields->linkedRows($kind), true);
        $reference = DB::transaction(function () use ($id, $activity, $rows, $kind) {
            $change = ContextCrs::lockForUpdate()->findOrFail($id);
            abort_unless(app(ContextAccess::class)->can($change, 'link'), 403);
            // The checked change request supplies both the parent and its department.
            $department = $change->department;
            if (is_numeric($department)) {
                Departments::whereKey($department)->lockForUpdate()->first();
            }
            $latest = DB::table($kind)->where('department', $department)->orderByDesc($kind === 'ohs' ? 'id' : 'Eid')->lockForUpdate()->first();
            $common = ['department' => $department, 'context_id' => $id, 'created_at' => $this->now()];
            $count = (int) ($latest->count ?? 0) + 1;
            if ($kind === 'ohs') {
                return $this->saveSafetyRisks($activity, $rows, $common, $count);
            }

            return $this->saveAspects($activity, $rows, $common, $count);
        });
        $this->audit('Added '.$kind.' activity '.$reference.' to change request '.$id);
        if ($kind === 'ohs') {
            foreach (DB::table('hses')->pluck('email')->filter()->unique() as $email) {
                $this->send($email, new NewOhsRiskAdded(['actid' => $reference]));
            }
        }

        return $this->saved('changes', $id, $kind === 'ohs' ? 'Health and safety risks added.' : 'Environmental aspects added.');
    }

    private function saveSafetyRisks(array $activity, array $rows, array $common, int $count): string
    {
        $department = $common['department'];
        $code = is_numeric($department) ? Departments::whereKey($department)->value('code') : $department;
        $reference = strtoupper(substr((string) $code, 0, 3)).$count;
        $id = DB::table('ohs')->insertGetId($activity + $common + [
            'actid' => $reference, 'count' => $count, 'postedby' => Auth::user()->employeeid,
        ]);
        foreach (array_values($rows) as $index => $row) {
            $original = $row['OrS'] * $row['OrL'];
            DB::table('ohsrisk')->insert($row + $common + [
                'ohs_id' => $id, 'riskid' => $index + 1, 'OrR' => $original, 'RR' => $row['RS'] * $row['RL'],
                'category' => $original <= 3 ? 'Low' : ($original <= 6 ? 'Medium' : 'High'),
            ]);
        }

        return $reference;
    }

    private function saveAspects(array $activity, array $rows, array $common, int $count): string
    {
        $activity['team'] = implode(' , ', $activity['team'] ?? []);
        $id = DB::table('environment')->insertGetId($activity + $common + [
            'date' => now()->toDateString(), 'count' => $count,
            'useremail' => Auth::user()->email, 'created_by' => Auth::user()->employeeid,
        ], 'Eid');
        foreach (array_values($rows) as $index => $row) {
            $total = $row['A'] * $row['B'] * $row['C'] * $row['D'] * $row['E'];
            DB::table('enviaspects')->insert($row + $common + [
                'Eid' => $id, 'aspect_id' => $index + 1, 'total' => $total, 'posted_by' => Auth::user()->employeeid,
                'HS' => $total >= 200 ? 'HS' : ($total >= 100 ? 'MS' : 'NS'),
            ]);
        }

        return (string) $id;
    }

    private function requireChange(int $id, string $action): ContextCrs
    {
        $change = ContextCrs::findOrFail($id);
        abort_unless(app(ContextAccess::class)->can($change, $action), 403, 'This action is unavailable at the current stage or for your assignment.');

        return $change;
    }

    private function verifyVersion($record, $token): void
    {
        if ($token !== null) {
            abort_unless(is_string($token) && hash_equals(app(ModuleRecordVersion::class)->token($record), $token),
                409, 'This record has changed. Refresh the record before trying again.');
        }
    }

    private function updateStage(ContextCrs $change, array $data): void
    {
        DB::transaction(function () use ($change, $data) {
            $current = DB::table('context_crs')->where('id', $change->id)->lockForUpdate()->first();
            $before = $change->getRawOriginal();
            abort_unless($current && (array) $current === $before, 409, 'This record has changed. Refresh the record before trying again.');
            DB::table('context_crs')->where('id', $change->id)->update($data + ['updated_at' => $this->now()]);
            if (Schema::hasTable('module_workflow_events')) {
                $diff = [];
                foreach ($data as $key => $value) {
                    if (($before[$key] ?? null) != $value) {
                        $diff[$key] = ['before' => $before[$key] ?? null, 'after' => $value];
                    }
                }
                if ($diff) {
                    DB::table('module_workflow_events')->insert([
                        'module' => 'context', 'record_id' => $change->id,
                        'action' => $data['status'] ?? 'Updated',
                        'actor_type' => Auth::guard('admin')->check() ? 'admin' : 'user',
                        'actor_id' => Auth::id(), 'changes' => json_encode($diff, JSON_INVALID_UTF8_SUBSTITUTE),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    private function independent($initiator, $reviewer, $approver, string $prefix = ''): void
    {
        if ($reviewer && (string) $initiator === (string) $reviewer) {
            throw ValidationException::withMessages([$prefix.'rev_authority' => 'Select a reviewer who did not initiate the change.']);
        }
        if ($approver && in_array((string) $approver, [(string) $initiator, (string) $reviewer], true)) {
            throw ValidationException::withMessages([$prefix.'appr_authority' => 'Select an approver who did not initiate or review the change.']);
        }
    }

    private function form(string $kind, string $title, string $path, array $sections, array $extra = [])
    {
        return view('user.context.form', $extra + [
            'kind' => $kind, 'formTitle' => $title, 'action' => url($path),
            'sections' => $sections, 'model' => ModenaDisable::first(),
        ]);
    }

    private function validated(Request $request, array $sections, string $prefix = ''): array
    {
        [$rules, $labels] = app(ContextFields::class)->rules($sections, $prefix);

        $data = $request->validate($rules, [], $labels);
        foreach ($sections as $fields) {
            foreach ($fields as $key => $field) {
                if ($field['type'] === 'multi' && !Arr::has($data, $prefix.$key)) {
                    Arr::set($data, $prefix.$key, []);
                }
            }
        }

        return $data;
    }

    private function rows(Request $request, array $fields, bool $required): array
    {
        $input = $request->input('doc');
        if (is_array($input) && count(array_filter($input, 'is_array')) !== count($input)) {
            throw ValidationException::withMessages(['doc' => 'Each entry must contain its associated fields.']);
        }
        [$rules, $labels] = app(ContextFields::class)->rules([$fields], 'doc.*.');
        $data = $request->validate(['doc' => ($required ? 'required' : 'nullable').'|array|max:100'] + $rules, [], $labels);
        $rows = array_map(function ($row) use ($fields) {
            return Arr::only($row, array_keys($fields));
        }, $data['doc'] ?? []);
        $rows = array_filter($rows, function ($row) {
            return count(array_filter($row, function ($value) {
                return $value !== null && $value !== '';
            })) > 0;
        });
        if (array_key_exists('reqip', $fields)) {
            foreach ($rows as $index => $row) {
                if (!filled($row['reqip'] ?? null)) {
                    throw ValidationException::withMessages(['doc.'.$index.'.reqip' => 'Enter the requirement text.']);
                }
            }
        }
        if ($required && !$rows) {
            throw ValidationException::withMessages(['doc' => 'Add at least one complete entry.']);
        }

        return $rows;
    }

    private function changeValues(array $data): array
    {
        $data = $this->lists($data, ['category']);
        if (array_key_exists('severity', $data)) {
            $data['severities_id'] = $data['severity'];
        }

        return Arr::except($data, ['severity', 'file', 'question']);
    }

    private function lists(array $data, array $keys): array
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $data[$key] ? implode(',', array_unique($data[$key])) : null;
                if (strlen((string) $data[$key]) > 255) {
                    throw ValidationException::withMessages([$key => 'Select fewer options for this field.']);
                }
            }
        }

        return $data;
    }

    private function storeAttachment($upload): ?string
    {
        if (!$upload) {
            return null;
        }
        $cleanName = preg_replace('/[^\p{L}\p{N}. _-]+/u', '-', basename($upload->getClientOriginalName()));
        $name = bin2hex(random_bytes(16)).'--'.mb_strcut($cleanName ?: 'attachment', 0, 180);
        if (!$upload->storeAs('context-files', $name, 'local')) {
            throw ValidationException::withMessages(['file' => 'The attachment could not be stored. Try again.']);
        }

        return $name;
    }

    private function queryId(Request $request): int
    {
        $value = $request->input('val');
        abort_unless(is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0, 404);

        return (int) $value;
    }

    private function saved(string $kind, ?int $id, string $message)
    {
        $url = $id ? ContextRegister::recordUrl($kind, $id) : route(ContextRegister::PAGES[$kind][1]);
        session()->flash('msg', $message);
        if (request()->expectsJson()) {
            return response()->json(['redirect' => $url]);
        }

        return redirect($url);
    }

    private function now(): string
    {
        // Other Context and linked-module pages still read the legacy date format.
        return now()->format('d-m-Y h:i:s A');
    }

    private function audit(string $activity): void
    {
        $date = now();
        DB::table('viewactivity')->insert([
            'name' => Auth::user()->name, 'email' => Auth::user()->email,
            'date' => $date->toDateString(), 'time' => $date->format('H:i:s'),
            'activity' => $activity, 'type' => 'user',
        ]);
    }

    private function notify(ContextCrs $change, string $mailable, $recipients): void
    {
        $data = [
            'crid' => $change->crid,
            'recordUrl' => ContextRegister::recordUrl('changes', $change->id),
            'title' => $change->title,
            'crpriority' => $change->priorityDetails->name ?? $change->priority ?? '—',
            'crseverity' => $change->severity->name ?? '—',
            'reviewed_by' => $change->reviewedBy->name ?? '',
            'approved_by' => $change->approvedBy->name ?? '',
            'description' => $change->description ?? '—',
        ];
        foreach (collect($recipients)->filter()->unique() as $email) {
            $this->send($email, new $mailable($data));
        }
    }

    private function send(string $email, $mailable): void
    {
        try {
            Mail::to($email)->send($mailable);
        } catch (\Exception $exception) {
            \Illuminate\Support\Facades\Log::warning('Context notification delivery failed', ['exception' => $exception]);
            session()->flash('errmsg', 'The record was saved. One or more email notifications could not be sent.');
        }
    }
}
