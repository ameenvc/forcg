<?php

namespace App\Http\Controllers;

use App\Environment;
use App\Ohs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

class AssessmentRegisterController extends Controller
{
    public function overview(Request $request, bool $environmental)
    {
        $format = $request->validate(['export' => 'nullable|in:pdf,csv,word,print'])['export'] ?? null;
        $analysis = app(\App\Services\AssessmentPriorityAnalysis::class);
        $priority = $analysis->summary($request, $environmental, $this->workflowPermissions($request, $environmental, []));
        if ($format !== null) {
            $report = $analysis->overviewReport($priority, $environmental);
            if ($format === 'print') {
                $brand = app(\App\Services\ExportBranding::class)->resolve();
                return response()->view('user.audit.document', compact('report', 'brand') + ['printable' => true])
                    ->header('Cache-Control', 'private, no-store');
            }

            return app(\App\Services\AuditDocument::class)->download($report, $format);
        }

        return view('user.assessment.analysis', compact('environmental', 'priority') + [
            'model' => DB::table('modenadisable')->first(),
        ]);
    }

    public function show(Request $request, bool $environmental, ?string $type, array $scope = [], ?string $context = null, ?string $back = null, bool $hasGroupedView = false, ?int $assessmentId = null)
    {
        $input = $request->validate([
            'assessment' => 'nullable|integer|min:1',
            'preview' => 'nullable|in:1',
            'preview_item' => 'nullable|integer|min:1',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'q' => 'nullable|string|max:150',
            'status' => 'nullable|string|max:50',
            'department' => 'nullable|integer|min:1',
            'owner' => 'nullable|integer|min:1',
            'rating' => 'nullable|in:high,medium,low',
            'sort' => 'nullable|in:reference,activity,department,status',
            'items' => 'nullable|in:1',
            'work' => 'nullable|in:1',
            'attention' => 'nullable|in:overdue,evidence,aging,review,verification,unsubmitted',
            'opened_year' => 'nullable|integer|between:1900,9998',
            'archived' => 'nullable|in:1',
            'rows' => 'nullable|in:10,25,50,100',
            'item_sort' => 'nullable|in:subject,reference,rating',
            'from_page' => 'nullable|integer|min:1',
            'export' => 'nullable|in:csv,pdf,excel,word,print',
        ]);

        if ($assessmentId !== null) {
            $input['assessment'] = $assessmentId;
        }

        $module = $environmental ? 'Environmental Aspects' : 'Health & Safety Risk';
        $base = $environmental ? '/user/enviaspects' : '/user/ohsrisk';
        $registerUrl = url($base.($environmental ? '/all' : '/masterlist').($type ? '/'.rawurlencode($type) : ''));
        if ($scope) {
            $registerUrl = $request->url();
        }
        $hasGroupedView = $hasGroupedView || !$scope;
        $table = $environmental ? 'environment' : 'ohs';
        $parentKey = $environmental ? 'Eid' : 'id';
        $reference = $environmental ? 'count' : 'actid';
        $status = $environmental ? 'status' : 'risk_status';
        $itemTable = $environmental ? 'enviaspects' : 'ohsrisk';
        $itemKey = $environmental ? 'Eid' : 'ohs_id';
        $itemId = $environmental ? 'slno' : 'id';
        $rating = $environmental ? 'HS' : 'category';
        $ratings = $environmental ? ['high' => 'HS', 'medium' => 'MS', 'low' => 'NS']
            : ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'];
        $ratingLabels = $environmental ? ['HS' => 'High', 'MS' => 'Medium', 'NS' => 'No significance']
            : array_combine(array_values($ratings), array_values($ratings));
        $itemName = $environmental ? 'Aspects' : 'Risks';
        $activeRating = $input['rating'] ?? ($type !== null && isset($ratings[$type]) ? $type : null);
        $environmentalStatuses = ['Review Pending', 'Reviewed', 'Approved', 'Rejected', 'Approved Aspect'];
        $archived = isset($input['archived']);
        $archiveAccess = $this->canArchive($request, $environmental);
        abort_if($archived && !$archiveAccess, 403);
        $parents = $environmental ? Environment::query()->whereIn('environment.status', $archived ? ['Archived'] : $environmentalStatuses)
            : Ohs::query();
        if (!$environmental && $archived) {
            $parents->onlyTrashed();
        }
        $parents = $parents->toBase();

        $departmentOptions = !$scope && !isset($input['assessment']) && !isset($input['export'])
            ? DB::table('departments')->whereIn('id', (clone $parents)->select("$table.department"))
                ->orderBy('departmentname')->pluck('departmentname', 'id')
            : collect();
        if (!$scope && isset($input['department'])) {
            $parents->where("$table.department", $input['department']);
            if (!$environmental) {
                $context = DB::table('departments')->where('id', $input['department'])->value('departmentname');
                $back = url('user/ohsrisk/folder');
            }
        }

        foreach ($scope as $column => $value) {
            if ($column === 'location' && $value === null) {
                $parents->where(function ($query) use ($table) {
                    $query->whereNull("$table.location")->orWhere("$table.location", '');
                });
            } else {
                $parents->where("$table.$column", $value);
            }
        }

        if (isset($input['assessment'])) {
            $parents->where("$table.$parentKey", $input['assessment']);
        }

        $ownerColumn = $environmental ? 'useremail' : 'postedby';
        $ownerKey = $environmental ? 'email' : 'employeeid';
        $ownerOptions = collect();
        if (!isset($input['assessment']) && !isset($input['export'])) {
            $people = \App\User::where(function ($users) use ($parents, $table, $ownerColumn, $ownerKey, $environmental, $parentKey) {
                $users->whereIn("users.$ownerKey", (clone $parents)->select("$table.$ownerColumn"));
                if (!$environmental) {
                    $users->orWhereIn('users.id', DB::table('ohs_riskowners')->select('user_id')
                        ->whereIn('ohs_id', (clone $parents)->select("$table.$parentKey")));
                }
            });
            $ownerOptions = $people->orderBy('name')->pluck('name', 'id');
        }
        if (isset($input['owner'])) {
            $person = \App\User::findOrFail($input['owner']);
            $parents->where(function ($match) use ($person, $table, $ownerColumn, $ownerKey, $environmental, $parentKey) {
                if ($person->$ownerKey === null || $person->$ownerKey === '') {
                    $match->whereRaw('1 = 0');
                } else {
                    $match->where("$table.$ownerColumn", $person->$ownerKey);
                }
                if (!$environmental) {
                    $match->orWhereIn("$table.$parentKey", DB::table('ohs_riskowners')->select('ohs_id')->where('user_id', $person->id));
                }
            });
        }

        $items = DB::table($itemTable)->select(
            "$itemTable.$itemKey as assessment_id",
            "$itemTable.".($environmental ? 'aspect_id' : 'riskid').' as reference',
            "$itemTable.".($environmental ? 'enviaspects' : 'hazards').' as subject',
            "$itemTable.".($environmental ? 'potential' : 'affect').' as impact',
            "$itemTable.$rating as rating"
        );

        if (isset($input['assessment']) && !isset($input['export'])) {
            $assessment = $parents->leftJoin('departments', 'departments.id', '=', "$table.department")
                ->select("$table.*", 'departments.departmentname')->where("$table.$parentKey", $input['assessment'])->first();
            abort_unless($assessment, 404);

            // Detail pages always show the full assessment, including items outside the register filter.
            $scores = $environmental ? ['A', 'B', 'C', 'D', 'E', 'total', 'control', 'ER', 'details', 'proc_no', 'procedure']
                : ['OrS', 'OrL', 'OrR', 'RS', 'RL', 'RR', 'control', 'additional', 'monitor'];
            $items->addSelect("$itemTable.$itemId as item_id");
            foreach ($scores as $field) {
                $items->addSelect("$itemTable.$field");
            }
            if (Schema::hasColumn($itemTable, 'standard_visual')) {
                $items->addSelect("$itemTable.standard_visual");
            }
            $obligationsAvailable = $environmental && Schema::hasColumn($itemTable, 'obligation_reference');
            if ($obligationsAvailable) {
                $items->addSelect("$itemTable.obligation_reference");
            }
            $ratingOrder = "CASE $itemTable.$rating WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END";
            if (isset($input['preview'])) {
                abort_if($archived, 404);
                $details = $environmental ? ['status', 'created_at', 'reviewed_at']
                    : ['proc_no', 'procedur', 'risk_status', 'created_at', 'reviewed_at'];
                foreach ($details as $field) {
                    $items->addSelect("$itemTable.$field");
                }
                if (isset($input['preview_item'])) {
                    $items->where("$itemTable.$itemId", $input['preview_item']);
                }
                $previewRecords = $items->where("$itemTable.$itemKey", $input['assessment'])
                    ->orderByRaw($ratingOrder, array_values($ratings))->orderBy("$itemTable.$itemId")->limit(9)->get();
                $photoModule = $environmental ? 'aspect' : 'risk';
                $photoDisk = Storage::disk('local');
                foreach ($previewRecords as $record) {
                    $photoPath = AssessmentPhotoController::path($photoModule, $assessment->$parentKey, $record->item_id);
                    $record->photo_url = $photoDisk->exists($photoPath)
                        ? route('assessment.photo.show', [$photoModule, $assessment->$parentKey, $record->item_id])
                        : null;
                }
                abort_if(isset($input['preview_item']) && $previewRecords->isEmpty(), 404);
                $fullRecord = $registerUrl.'?'.http_build_query($request->except(['preview', 'preview_item']));
                $assessmentPeople = !$environmental ? $this->assessmentPeople([$assessment->$parentKey], [$assessment->postedby]) : [];
                $team = !$environmental ? \App\OhsTeam::where('ohs_id', $assessment->id)->with('employee')->get()
                    ->map(function ($member) { return $member->employee->emp_name ?? null; })
                    ->filter()->unique()->implode(', ') : null;
                $previewLocation = !$environmental && ctype_digit((string) $assessment->location)
                    ? (\App\Location::find($assessment->location)->name ?? $assessment->location)
                    : ($assessment->location ?? null);

                $workflowActions = [];
                if (!$archived) {
                    $permissions = $this->workflowPermissions($request, $environmental, [$assessment->$parentKey]);
                    $available = $this->assessmentActions($assessment->$parentKey, $assessment->$status, $assessment->department,
                        $environmental ? $assessment->useremail : $assessment->postedby, $permissions, $environmental, $base, $type);
                    foreach (array_intersect_key($available, array_flip(['Initial review', 'Approve assessment', 'Periodic review', 'Resubmit'])) as $label => $href) {
                        $workflowActions[] = compact('label', 'href');
                    }
                }

                return response()->json(['view' => view('user.assessment.preview', compact(
                    'assessment', 'previewRecords', 'module', 'itemName', 'reference', 'status',
                    'ratingLabels', 'environmental', 'fullRecord', 'assessmentPeople', 'previewLocation', 'team', 'workflowActions'
                ) + ['itemPreview' => isset($input['preview_item'])])->render()])->header('Cache-Control', 'private, no-store');
            }
            if ($archived) {
                $assessment->$status = 'Archived';
            }
            $workflow = $this->workflowPermissions($request, $environmental, [$assessment->$parentKey]);
            $items->where("$itemTable.$itemKey", $input['assessment']);
            $itemSort = $input['item_sort'] ?? 'rating';
            if ($itemSort === 'rating') {
                $items->orderByRaw($ratingOrder, array_values($ratings));
            } else {
                $items->orderBy($itemSort);
            }
            $records = $items->orderBy("$itemTable.$itemId")->paginate((int) ($input['rows'] ?? 25))->appends($request->except('page'));

            $followupsAvailable = Schema::hasTable('assessment_followups');
            $followups = $followupsAvailable ? DB::table('assessment_followups as tasks')->leftJoin('users', 'users.id', '=', 'tasks.owner_id')
                ->where('tasks.module', $environmental ? 'aspects' : 'ohs')->where('tasks.assessment_id', $assessment->$parentKey)
                ->whereIn('tasks.item_id', $records->pluck('item_id'))->orderBy('tasks.due_on')
                ->select('tasks.*', 'users.name as owner')->get()->groupBy('item_id') : collect();
            $followupOwners = $followupsAvailable && $workflow['edit']
                ? \App\User::orderBy('name')->pluck('name', 'id') : collect();
            $photoModule = $environmental ? 'aspect' : 'risk';
            $photoDisk = Storage::disk('local');
            foreach ($records as $record) {
                $path = AssessmentPhotoController::path($photoModule, $assessment->$parentKey, $record->item_id);
                $record->photo_url = !$archived && $photoDisk->exists($path)
                    ? route('assessment.photo.show', [$photoModule, $assessment->$parentKey, $record->item_id]) : null;
            }

            return view('user.assessment.detail', compact(
                'assessment', 'records', 'module', 'itemName', 'reference', 'status', 'ratingLabels', 'registerUrl', 'context', 'hasGroupedView',
                'followupsAvailable', 'followups', 'followupOwners', 'archived', 'obligationsAvailable'
            ) + [
                'actions' => $archived ? [] : $this->assessmentActions($assessment->$parentKey, $assessment->$status, $assessment->department,
                    $environmental ? $assessment->useremail : $assessment->postedby, $workflow, $environmental, $base, $type, false),
                'history' => Schema::hasTable('assessment_workflow_events') ? DB::table('assessment_workflow_events')
                    ->where('module', $environmental ? 'aspects' : 'ohs')->where('assessment_id', $assessment->$parentKey)
                    ->orderByDesc('id')->paginate(25, ['*'], 'history_page')
                    ->appends($request->except('history_page')) : collect(),
                'canArchive' => !$archived && ($workflow['archive'] || ($workflow['owner'] && in_array($assessment->$status, ['Review Pending', 'Rejected'], true)
                    && (string) $workflow['owner'] === (string) ($environmental ? $assessment->useremail : $assessment->postedby))),
                'canEditItems' => !$archived && $workflow['edit'],
                'illustrationChoices' => !$archived && $workflow['edit'] ? app(\App\Services\AssessmentIllustrations::class)->choices($environmental ? 'aspect' : 'risk') : collect(),
                'itemActions' => $archived ? [] : $this->actionsForItems($records, $workflow, $environmental, $base, $type),
                'deletableItems' => $archived ? collect() : $this->deletableItems($records, $workflow, $environmental),
                'environmental' => $environmental,
                'assessmentPeople' => !$environmental ? $this->assessmentPeople([$assessment->$parentKey], [$assessment->postedby]) : [],
                'locationName' => !$environmental && ctype_digit((string) $assessment->location)
                    ? (\App\Location::find($assessment->location)->name ?? $assessment->location)
                    : ($assessment->location ?? null),
                'model' => DB::table('modenadisable')->first(),
            ]);
        }

        $itemQuery = (clone $items)->when($environmental && in_array($type, ['high', 'medium', 'low', 'c'], true), function ($query) use ($itemTable, $type) {
            $query->where("$itemTable.status", 'Reviewed');
            if ($type === 'c') {
                $query->where("$itemTable.C", '2');
            }
        });
        $items = clone $itemQuery;
        $itemQuery->select([]);
        foreach (['from' => '>=', 'to' => '<='] as $bound => $operator) {
            if (!empty($input[$bound])) {
                $created = \App\Services\AssessmentPriorityAnalysis::creationDate($table);
                $parents->whereRaw("$created $operator ?", [$input[$bound]]);
            }
        }
        if (isset($input['opened_year'])) {
            $created = \App\Services\AssessmentPriorityAnalysis::creationDate($table);
            $parents->whereRaw("LEFT($created, 4) = ?", [$input['opened_year']]);
        }
        $workflow = isset($input['work']) ? $this->workflowPermissions($request, $environmental, []) : null;
        if ($workflow !== null) {
            \App\Services\AssessmentBacklog::forUser($parents, $environmental, $workflow, $request->user()->id);
        }
        if (in_array($input['attention'] ?? null, ['overdue', 'review', 'verification', 'unsubmitted'], true)) {
            \App\Services\AssessmentBacklog::filter($parents, $environmental, $input['attention'], $workflow, $workflow === null ? null : $request->user()->id);
        }
        if (($input['attention'] ?? null) === 'aging') {
            $created = \App\Services\AssessmentPriorityAnalysis::creationDate($table);
            $parents->whereIn("$table.$status", $environmental ? ['Review Pending', 'Reviewed'] : ['Review Pending'])
                ->whereRaw("$created <= ?", [today()->subDays(30)->toDateString()]);
        }
        if (($input['attention'] ?? null) === 'evidence' && Schema::hasTable('assessment_followups')) {
            $tasks = DB::table('assessment_followups as attention_tasks')->selectRaw('1')
                ->where('attention_tasks.module', $environmental ? 'aspects' : 'ohs')
                ->whereColumn('attention_tasks.assessment_id', "$table.$parentKey");
            $verified = $tasks->where('attention_tasks.purpose', 'control')->whereColumn('attention_tasks.item_id', "$itemTable.$itemId")->whereNotNull('attention_tasks.verified_at');
            $parents->addWhereExistsQuery(DB::table($itemTable)->selectRaw('1')
                ->whereColumn("$itemTable.$itemKey", "$table.$parentKey")->where("$itemTable.$rating", $ratings['high'])
                ->addWhereExistsQuery($verified, 'and', true));
        }
        $statuses = $archived ? collect(['Archived']) : (clone $parents)->distinct()->orderBy("$table.$status")->pluck("$table.$status");
        $parents->leftJoin('departments', 'departments.id', '=', "$table.department");
        $itemView = isset($input['items']) || isset($input['assessment']);
        $groupedLayout = $request->query('layout') === 'grouped';
        $groupedExport = $groupedLayout && isset($input['export']);
        $groupedView = $groupedLayout && !$archived && !isset($input['export']) && !$itemView;
        if (isset($input['q'])) {
            $term = '%'.$input['q'].'%';
            $referencePrefix = $environmental ? 'ENV' : 'OHS';
            $itemPrefix = $environmental ? 'I' : 'R';
            if (preg_match('/^'.$referencePrefix.'-(?:A-)?([0-9]{1,18})$/i', trim($input['q']), $matches)) {
                $parents->where("$table.$parentKey", (int) $matches[1]);
            } elseif ($itemView && preg_match('/^'.$referencePrefix.'-'.$itemPrefix.'-([0-9]{1,18})$/i', trim($input['q']), $matches)) {
                $exactItemReference = true;
                $items->where("$itemTable.$itemId", (int) $matches[1]);
            } else {
                $parents->where(function ($query) use ($table, $reference, $term, $itemView, $groupedLayout, $itemQuery, $itemTable, $itemKey, $parentKey, $environmental) {
                    $query->where("$table.$reference", 'like', $term)
                        ->orWhere("$table.activity", 'like', $term)
                        ->orWhere('departments.departmentname', 'like', $term);
                    if ($groupedLayout) {
                        $subject = $environmental ? 'enviaspects' : 'hazards';
                        $legacy = $environmental ? 'aspect_id' : 'riskid';
                        $groupItems = (clone $itemQuery)->whereColumn("$itemTable.$itemKey", "$table.$parentKey")
                            ->where(function ($child) use ($subject, $legacy, $itemTable, $term) {
                                $child->where("$itemTable.$subject", 'like', $term)->orWhere("$itemTable.$legacy", 'like', $term);
                            })->selectRaw('1');
                        $query->addWhereExistsQuery($groupItems, 'or');
                    } elseif ($itemView) {
                        $query->orWhere('items.subject', 'like', $term)->orWhere('items.reference', 'like', $term);
                    }
                });
            }
        }
        $priorityCounts = null;
        if (!isset($input['export'])) {
            $countQuery = clone $parents;
            if ($itemView) {
                $countQuery->joinSub($items, 'items', 'items.assessment_id', '=', "$table.$parentKey");
                $hasHigh = 'items.rating = ?';
                $highBindings = [$ratings['high']];
            } else {
                $highItems = (clone $itemQuery)->whereColumn("$itemTable.$itemKey", "$table.$parentKey")
                    ->where("$itemTable.$rating", $ratings['high'])->selectRaw('1');
                $hasHigh = 'EXISTS ('.$highItems->toSql().')';
                $highBindings = $highItems->getBindings();
            }

            $priorityCounts = $countQuery->selectRaw(
                "COUNT(*) AS all_count,
                 SUM(CASE WHEN $table.$status = ? THEN 1 ELSE 0 END) AS pending_count,
                 SUM(CASE WHEN $table.$status = ? THEN 1 ELSE 0 END) AS returned_count,
                 SUM(CASE WHEN $table.$status = ? THEN 1 ELSE 0 END) AS approval_count,
                 SUM(CASE WHEN $hasHigh THEN 1 ELSE 0 END) AS high_count",
                array_merge(['Review Pending', 'Rejected', 'Reviewed'], $highBindings)
            )->first();
        }
        if (!$archived && !empty($input['status'])) {
            $parents->where("$table.$status", $input['status']);
        }

        $matching = clone $itemQuery;
        if ($activeRating !== null) {
            $matching->where("$itemTable.$rating", $ratings[$activeRating]);
        }

        $query = $parents->select(
            "$table.$parentKey as assessment_id", "$table.$reference as assessment_reference",
            "$table.activity", 'departments.departmentname', "$table.$status as status", "$table.$ownerColumn as assessment_owner", "$table.department as department_id"
        );
        $exportFields = [];
        if ($itemView) {
            if (isset($input['export'])) {
                $fields = $environmental
                    ? ['ER', 'details', 'control', 'A', 'B', 'C', 'D', 'E']
                    : ['R_NR_EM', 'control', 'additional', 'OrS', 'OrL', 'OrR', 'RS', 'RL', 'RR', 'monitor'];
                foreach ($fields as $field) {
                    $exportFields[$field] = config('assessment_fields.labels.'.$field);
                }
                if ($environmental) {
                    $exportFields['total'] = 'Significance score';
                    if (Schema::hasColumn($itemTable, 'obligation_reference')) {
                        $exportFields['obligation_reference'] = config('assessment_fields.labels.obligation_reference');
                    }
                }
                $exportFields += ['created_at' => 'Item created', 'reviewed_at' => 'Item reviewed'];
                if ($environmental) {
                    $exportFields['posted_by'] = 'Recorded by (employee ID)';
                    $exportFields['reviewed_by'] = 'Reviewed by (employee ID)';
                }
                foreach ($exportFields as $field => $label) {
                    $items->addSelect("$itemTable.$field");
                    $query->addSelect("items.$field");
                }
            }
            if ($activeRating !== null) {
                $items->where("$itemTable.$rating", $ratings[$activeRating]);
            }
            if (!isset($input['export'])) {
                $displayFields = $environmental ? ['ER', 'total']
                    : ['R_NR_EM as ER', 'OrR', 'RR', 'monitor'];
                foreach ($displayFields as $field) {
                    $items->addSelect("$itemTable.$field");
                    $alias = explode(' as ', $field);
                    $query->addSelect('items.'.end($alias));
                }
            }
            $join = $groupedExport && $activeRating === null && empty($exactItemReference)
                ? 'leftJoinSub' : 'joinSub';
            $query->$join($items->addSelect("$itemTable.$itemId as item_id"),
                'items', 'items.assessment_id', '=', "$table.$parentKey")
                ->addSelect('items.item_id', 'items.reference', 'items.subject', 'items.impact', 'items.rating');
        } else {
            $query->selectSub((clone $itemQuery)->whereColumn("$itemTable.$itemKey", "$table.$parentKey")
                ->selectRaw('count(*)'), 'item_count');
            foreach ($ratings as $label => $value) {
                $query->selectSub((clone $itemQuery)->whereColumn("$itemTable.$itemKey", "$table.$parentKey")
                    ->where("$itemTable.$rating", $value)->selectRaw('count(*)'), $label.'_count');
            }
            if ($activeRating !== null || ($environmental && $type === 'c')) {
                $query->addWhereExistsQuery($matching->whereColumn("$itemTable.$itemKey", "$table.$parentKey")->selectRaw('1'));
            }
        }

        $sorts = ['reference' => "$table.$reference", 'activity' => "$table.activity",
            'department' => 'departments.departmentname', 'status' => "$table.$status"];
        $query->orderBy($sorts[$input['sort'] ?? 'reference'])->orderBy("$table.$parentKey");
        if ($itemView) {
            if (isset($input['assessment'], $input['export'])) {
                $itemSort = $input['item_sort'] ?? 'rating';
                if ($itemSort === 'rating') {
                    $query->orderByRaw('CASE items.rating WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END', array_values($ratings));
                } else {
                    $query->orderBy('items.'.$itemSort);
                }
            }
            $query->orderBy('items.item_id');
        }

        if (isset($input['export'])) {
            $query->selectSub(\App\User::whereColumn("users.$ownerKey", "$table.$ownerColumn")
                ->select('users.name')->orderBy('users.id')->limit(1)->toBase(), 'assessor_name');
            if ($itemView) {
                $parentFields = $environmental ? ['team' => 'Team'] : ['type' => 'Risk type', 'team' => 'Team', 'legal' => 'Related legal requirement'];
                foreach ($parentFields as $field => $label) {
                    $query->addSelect("$table.$field");
                }
                $exportFields += $parentFields;
            }

            return app(\App\Services\AssessmentExport::class)->download($query, $input['export'], $environmental, $itemView,
                $ratingLabels, $exportFields, $archived);
        }

        $records = (clone $query)->paginate((int) ($input['rows'] ?? 25))->appends($request->except('page'));
        $workflow = $this->workflowPermissions($request, $environmental, $records->pluck('assessment_id')->all());
        $rowActions = [];
        foreach ($records as $record) {
            if ($archived) {
                $record->status = 'Archived';
                continue;
            }
            $rowActions[$record->assessment_id] = $this->assessmentActions($record->assessment_id, $record->status, $record->department_id,
                $record->assessment_owner, $workflow, $environmental, $base, $type);
        }
        $assessmentRecordRoute = !$scope && !$type
            ? ($environmental ? 'enviaspects.assessment' : 'ohsrisk.assessment')
            : null;
        if ($groupedView) {
            $groupFields = $environmental ? ['ER', 'total', 'status as item_status']
                : ['R_NR_EM as ER', 'OrR', 'RR', 'monitor', 'risk_status as item_status'];
            $groups = (clone $items)->whereIn("$itemTable.$itemKey", $records->pluck('assessment_id'))
                ->when($activeRating !== null, function ($groupItems) use ($itemTable, $rating, $ratings, $activeRating) {
                    $groupItems->where("$itemTable.$rating", $ratings[$activeRating]);
                })
                ->addSelect("$itemTable.$itemId as item_id", ...array_map(function ($field) use ($itemTable) { return "$itemTable.$field"; }, $groupFields))
                ->orderBy("$itemTable.$itemId")->get()->groupBy('assessment_id');

            $environmentalAssessors = $environmental ? \App\User::whereIn('email', $records->pluck('assessment_owner'))->pluck('name', 'email') : collect();
            $assessmentPeople = $environmental ? [] : $this->assessmentPeople($records->pluck('assessment_id')->all(), $records->pluck('assessment_owner')->all());
            $itemActions = $this->actionsForItems($groups->collapse(), $workflow, $environmental, $base, $type);
            $deletableItems = $this->deletableItems($groups->collapse(), $workflow, $environmental);
            $canSelectRisks = !$environmental && $request->user()
                && DB::table('representatives')->where('email', $request->user()->email)->exists();
            $createUrl = $environmental ? url('user/enviaspects/add') : route('addohsrisk', ['type' => $type]);

            $summary = DB::query()->fromSub((clone $query)->reorder(), 'grouped_assessments')
                ->selectRaw('SUM(item_count) as item_count, SUM(high_count) as high_count')->first();

            return view('user.assessment.grouped-register', compact('module', 'records', 'groups', 'input', 'registerUrl',
                'context', 'rowActions', 'assessmentRecordRoute', 'ratingLabels', 'back', 'ownerOptions', 'departmentOptions', 'statuses', 'activeRating',
                'environmentalAssessors', 'summary', 'assessmentPeople', 'environmental', 'itemActions', 'deletableItems', 'createUrl', 'canSelectRisks') + ['model' => DB::table('modenadisable')->first()]);
        }

        return view('user.assessment.register', compact(
            'module', 'itemName', 'records', 'statuses', 'activeRating', 'ratingLabels', 'itemView', 'registerUrl', 'input', 'context', 'back', 'hasGroupedView', 'departmentOptions', 'rowActions', 'assessmentRecordRoute', 'priorityCounts', 'archiveAccess', 'archived', 'ownerOptions'
        ) + [
            'model' => DB::table('modenadisable')->first(),
            'followupsAvailable' => Schema::hasTable('assessment_followups'),
            'assessmentPeople' => !$environmental
                ? $this->assessmentPeople($records->pluck('assessment_id')->all(), $records->pluck('assessment_owner')->all()) : [],
            'environmentalAssessors' => $environmental ? \App\User::whereIn('email', $records->pluck('assessment_owner'))->pluck('name', 'email') : collect(),
            'itemActions' => $itemView && !$archived ? $this->actionsForItems($records, $workflow, $environmental, $base, $type) : [],
            'deletableItems' => $itemView && !$archived ? $this->deletableItems($records, $workflow, $environmental) : collect(),
            'createUrl' => url($base.'/add'.(!$environmental && $type ? '/'.rawurlencode($type) : '')),
        ]);
    }

    private function assessmentPeople(array $ids, array $employeeIds): array
    {
        if (!$ids) {
            return [];
        }
        $assessors = \App\User::whereIn('employeeid', array_filter($employeeIds))->pluck('name', 'employeeid');
        $owners = DB::table('ohs_riskowners')->join('users', 'users.id', '=', 'ohs_riskowners.user_id')
            ->whereIn('ohs_riskowners.ohs_id', $ids)->whereNull('users.deleted_at')
            ->get(['ohs_riskowners.ohs_id', 'users.name'])->groupBy('ohs_id')
            ->map(function ($group) {
                return $group->pluck('name')->unique()->implode(', ');
            });
        return ['assessors' => $assessors, 'owners' => $owners];
    }

    private function canArchive(Request $request, bool $environmental): bool
    {
        $user = $request->user();

        return Gate::allows('delete-all') || Gate::allows($environmental ? 'delete-enviaspect' : 'delete-health')
            || (!$environmental && $user && DB::table('hses')->where('email', $user->email)->exists());
    }

    private function workflowPermissions(Request $request, bool $environmental, array $assessmentIds): array
    {
        $user = $request->user();
        $reviewers = $environmental ? 'envireviewers' : 'hses';
        $canEdit = Gate::allows($environmental ? 'edit-enviaspect' : 'edit-health') || Gate::allows('edit-all');

        return [
            'owner' => $environmental ? ($user->email ?? null) : ($user->employeeid ?? null),
            'review' => $user && DB::table($reviewers)->where('email', $user->email)->exists(),
            'edit' => $canEdit,
            'archive' => $this->canArchive($request, $environmental),
            'managed_departments' => !$environmental && $user ? DB::table('departments')->where('hod', $user->email)->pluck('id')->flip() : collect(),
            'periodic' => Gate::allows($environmental ? 'enviaspect-secondary-review' : 'ohsrisk-secondary-review'),
            'delete_aspects' => $environmental && (Gate::allows('delete-enviaspect') || Gate::allows('delete-all')),
            'owned' => !$environmental && $user && $assessmentIds
                ? DB::table('ohs_riskowners')->where('user_id', $user->id)->whereIn('ohs_id', $assessmentIds)->pluck('ohs_id')->flip()
                : collect(),
        ];
    }

    private function assessmentActions($id, $status, $department, $owner, array $permissions, bool $environmental, string $base, ?string $type, bool $includeEdit = true): array
    {
        $actions = [$environmental ? 'Add aspects' : 'Add risk' => $environmental ? 'addaspect' : 'addmore'];
        if ($includeEdit && $environmental && $permissions['edit']) {
            $actions['Edit assessment'] = 'newedit';
        }
        if ($status === 'Rejected' && $permissions['owner'] !== null && (string) $permissions['owner'] === (string) $owner) {
            $actions['Resubmit'] = 'resubmit';
        }
        if ($status === 'Review Pending' && $permissions['review']) {
            $actions['Initial review'] = 'review';
        }
        if ($status === 'Reviewed' && ($permissions['periodic'] || $permissions['owned']->has($id) || $permissions['managed_departments']->has($department))) {
            $actions['Periodic review'] = 'secondaryreview';
        }
        if ($environmental && $permissions['delete_aspects'] && in_array($status, ['Review Pending', 'Rejected'], true)) {
            $actions['Delete aspects'] = 'deleteaspect';
        }

        $suffix = !$environmental && in_array($type, ['divisional', 'subdivisional'], true) ? '/'.$type : '';
        $links = array_map(function ($action) use ($base, $id, $suffix) {
            return url("$base/$action".$suffix).'?'.http_build_query(['val' => $id]);
        }, $actions);
        if ($environmental && $status === 'Reviewed' && $permissions['review']) {
            $links['Approve assessment'] = route('user.enviaspects.approve', ['id' => $id]);
        }
        return $links;
    }

    private function deletableItems($records, array $permissions, bool $environmental)
    {
        $items = $records instanceof \Illuminate\Pagination\AbstractPaginator ? $records->getCollection() : $records;
        if ($items->isEmpty()) {
            return collect();
        }

        $parentKey = $environmental ? 'Eid' : 'id';
        $itemParent = $environmental ? 'Eid' : 'ohs_id';
        $owner = $environmental ? 'useremail' : 'postedby';
        $status = $environmental ? 'status' : 'risk_status';
        $parents = DB::table($environmental ? 'environment' : 'ohs')
            ->whereIn($parentKey, $items->pluck('assessment_id')->unique())
            ->whereIn($status, ['Review Pending', 'Rejected']);
        if (!$permissions['archive']) {
            if (!$permissions['owner']) {
                return collect();
            }
            $parents->where($owner, $permissions['owner']);
        }

        $eligible = DB::table($environmental ? 'enviaspects' : 'ohsrisk')
            ->whereIn($itemParent, $parents->select($parentKey))
            ->groupBy($itemParent)->havingRaw('COUNT(*) > 1')->pluck($itemParent)->flip();
        $withFollowups = Schema::hasTable('assessment_followups')
            ? DB::table('assessment_followups')->where('module', $environmental ? 'aspects' : 'ohs')
                ->whereIn('item_id', $items->pluck('item_id'))->pluck('item_id')->flip()
            : collect();

        return $items->filter(function ($item) use ($eligible, $withFollowups) {
            return $eligible->has($item->assessment_id) && !$withFollowups->has($item->item_id);
        })->pluck('item_id')->flip();
    }

    private function actionsForItems($records, array $permissions, bool $environmental, string $base, ?string $type): array
    {
        $actions = [];
        $suffix = !$environmental && in_array($type, ['divisional', 'subdivisional'], true) ? '/'.$type : '';
        foreach ($records as $record) {
            $id = $record->item_id;
            if ($permissions['edit']) {
                $actions[$id][$environmental ? 'Edit aspect' : 'Edit risk'] =
                    url($base.($environmental ? '/editenvi' : '/editreq_ohs'.$suffix)).'?'.http_build_query(['val' => $id]);
            }
            if ($permissions['review'] && ($environmental || ($record->RR ?? 0) >= 4)) {
                $actions[$id]['Control procedure'] = $environmental
                    ? route('user.enviaspect.action', ['id' => $id])
                    : url($base.'/action'.$suffix).'?'.http_build_query(['val' => $id]);
            }
        }
        return $actions;
    }
}
