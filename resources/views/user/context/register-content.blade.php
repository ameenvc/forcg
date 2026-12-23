@php
    $registerRoute = request()->routeIs('user.context.index') ? 'user.context.index' : \App\Services\ContextRegister::PAGES[$kind][1];
    $registerUrl = route($registerRoute);
    $filterValues = request()->only(array_merge(['q'], array_keys($options)));
    $hasFilters = collect($filterValues)->contains(function ($value) {
        return is_scalar($value) && trim((string) $value) !== '';
    });
    $searchPlaceholder = [
        'issues' => 'Search issues or IDs…',
        'parties' => 'Search parties, IDs, or requirements…',
        'changes' => 'Search changes or IDs…',
    ][$kind];
    $previewTitle = ['issues' => 'View issue', 'parties' => 'View interested party', 'changes' => 'View change request'];
    $typeStyles = ['external' => 'status-blue', 'internal' => 'status-success'];
    $significanceStyles = ['High' => 'status-red', 'Medium' => 'status-warning', 'Low' => 'status-success'];
    $bulkEdit = $kind === 'issues' ? 'editissues' : ($kind === 'changes' && $access->representative() ? 'change-log.edit' : null);
    $columns = ['id' => 'Record ID', 'title' => $kind === 'parties' ? 'Interested party' : 'Title'];
    if ($kind === 'changes') {
        $columns += ['category' => 'Change category', 'department' => 'Department', 'priority' => 'Priority', 'severity' => 'Severity', 'initiator' => 'Initiator', 'action_status' => 'Action progress', 'status' => 'Status'];
    } else {
        $columns += $kind === 'issues'
            ? ['type' => 'Type', 'issue' => 'Issue', 'purpose' => 'Purpose', 'monitoring' => 'Monitoring methodology', 'bias' => 'Bias', 'accountability' => 'Accountability', 'significance' => 'Significance', 'linked_items' => 'Linked Items']
            : ['type' => 'Type', 'purpose' => 'Purpose', 'requirements' => 'Requirements', 'accountability' => 'Accountability'];
        if (isset($options['applicability'])) {
            $columns['applicability'] = 'Applicability';
        }
        if (isset($options['review'])) {
            $columns['review'] = 'Review schedule';
        }
        $columns['status'] = 'Status';
    }
@endphp
    <div class="block block-rounded risk-register-card" data-context-live-register="{{ $kind }}">
        <div class="block-content block-content-full">
            @include('user.context.notices')
            <form class="register-toolbar context-toolbar" id="context-filters" action="{{ $registerUrl }}" method="GET">
                <div class="register-search">
                    <i class="fa fa-search" aria-hidden="true"></i>
                    <label class="sr-only" for="context-search">Search {{ \App\Services\ContextRegister::PAGES[$kind][0] }}</label>
                    <input id="context-search" name="q" type="search" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="{{ $searchPlaceholder }}" autocomplete="off">
                    <button class="context-search-clear" type="button" data-context-clear-search aria-label="Clear search" hidden>
                        <i class="fa fa-times" aria-hidden="true"></i>
                    </button>
                </div>
                @foreach(['sort', 'direction'] as $parameter)
                    @if(is_string(request($parameter)))<input type="hidden" name="{{ $parameter }}" value="{{ request($parameter) }}">@endif
                @endforeach
                <div class="register-toolbar-actions">
                    <noscript><button type="submit" class="btn btn-primary risk-header-button">Apply filters</button></noscript>
                    @include('user.context.register-exports', ['exportFilters' => $filterValues + request()->only(['sort', 'direction'])])
                </div>
            </form>
            <div class="register-view-options context-register-options">
                @isset($typeCounts)
                    @php
                        $activeType = $register->typeOptionValue($kind, is_string(request('type')) ? trim(request('type')) : '');
                    @endphp
                    <nav class="register-rating-tabs context-type-filters" aria-label="{{ $kind === 'issues' ? 'Issue type filters. Counts are for all issues.' : 'Party type filters. Counts are for all interested parties.' }}" data-context-type-filters hidden>
                        @foreach($typeTabs as $type => $label)
                            <button type="button" class="register-summary-card" data-tone="{{ strtolower((string) $type) }}" data-context-type-filter="{{ $type }}" aria-pressed="{{ $activeType === (string) $type ? 'true' : 'false' }}">
                                <span class="register-summary-label">{{ $label }}</span>
                                <strong>{{ number_format($typeCounts[$type]) }}</strong>
                            </button>
                        @endforeach
                    </nav>
                @endisset
                <span class="context-match-count" role="status">
                    @if($rows->total()) Showing {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} of {{ number_format($rows->total()) }} matching records
                    @else No matching records @endif
                </span>
                <span class="module-refresh-indicator" data-context-updating role="status" hidden>Updating…</span>
                <span class="context-filter-count" data-context-filter-count hidden></span>
                <a data-context-clear-filters href="{{ route($registerRoute, ['limit' => $rows->perPage()]) }}" @if(!$hasFilters) hidden @endif>Clear search &amp; filters</a>
                <label for="context-limit">Rows <span class="sr-only">per page</span>
                    <select id="context-limit" name="limit" form="context-filters">
                        @foreach([10, 25, 50, 100] as $limit)
                            <option value="{{ $limit }}" @if($rows->perPage() === $limit) selected @endif>{{ $limit }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <p class="text-danger mb-2" data-context-filter-error role="alert" hidden></p>
            <div class="register-selection-bar" data-context-bulk hidden>
                <strong data-context-selected>0 selected</strong>
                <span data-context-selection-note hidden>Includes selections from other pages</span>
                <button type="button" data-context-clear-selection>Clear selection</button>
                @if($bulkEdit)
                    <button type="button" class="btn register-secondary" data-context-edit-selected data-edit-url="{{ route($bulkEdit) }}" disabled>
                        <i class="fa fa-edit mr-1" aria-hidden="true"></i>Edit selected
                    </button>
                    <span data-context-selection-limit hidden>Select up to 100 records at a time.</span>
                @endif
                @if($kind === 'issues' && $access->issueEditor())
                    <form method="POST" action="{{ route('user.context.issues.bulk-delete') }}" data-context-delete-selected>
                        @csrf
                        <div data-context-delete-ids hidden></div>
                        <button type="submit" class="btn register-delete" disabled>
                            <i class="fa fa-trash mr-1" aria-hidden="true"></i>Delete Selected
                        </button>
                    </form>
                @endif
            </div>
            <span class="sr-only" role="status" data-context-selection-status></span>
            <div class="risk-table-scroll" role="region" aria-label="{{ \App\Services\ContextRegister::PAGES[$kind][0] }} table" tabindex="0">
                <table class="risk-module-table table table-vcenter risk-register-table context-table{{ $kind !== 'changes' ? ' context-register-table' : '' }}">
                    @if($kind !== 'changes')
                        <colgroup>
                            <col class="context-col-select">
                            @foreach($columns as $key => $label)
                                <col class="context-col-{{ $key }}">
                            @endforeach
                            <col class="context-col-actions">
                        </colgroup>
                    @endif
                    <thead>
                    <tr>
                        <th scope="col" class="context-check-cell"><input type="checkbox" aria-label="Select all records on this page" data-context-select-all disabled></th>
                        @foreach($columns as $key => $label)
                            <th scope="col" @if(isset($options[$key])) class="register-filter-heading" @elseif($key === 'linked_items') class="context-linked-items-heading" @endif>
                                @if(isset($options[$key]))
                                    @php
                                        $filterValue = request($key);
                                        $filterValue = is_scalar($filterValue) ? trim((string) $filterValue) : '';
                                        if ($key === 'type') {
                                            $filterValue = $register->typeOptionValue($kind, $filterValue);
                                        }
                                    @endphp
                                    <select class="register-header-filter{{ $filterValue !== '' ? ' is-filtered' : '' }}"
                                        form="context-filters" name="{{ $key }}" aria-label="Filter by {{ $label }}" data-context-column-filter>
                                        <option value="">{{ $label }}</option>
                                        @foreach($options[$key][1] as $value => $option)
                                            <option value="{{ $value }}" @if($filterValue === (string) $value) selected @endif>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif($key === 'linked_items')
                                    <strong class="context-linked-items-title">{{ $label }}</strong>
                                    <small class="context-linked-items-pair" aria-hidden="true">
                                        <span>Risks</span><span>Opportunities</span>
                                    </small>
                                @else
                                    {{ $label }}
                                @endif
                            </th>
                        @endforeach
                        <th scope="col" class="context-actions-cell">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $record)
                        @php
                            $recordId = $kind === 'parties' ? $record->Cid : $record->id;
                            $url = \App\Services\ContextRegister::recordUrl($kind, $recordId);
                            $title = $register->title($kind, $record);
                            if ($kind === 'parties') {
                                $requirements = $partyRequirements->get($recordId, collect());
                            }
                        @endphp
                        <tr>
                            <td class="context-check-cell"><input type="checkbox" value="{{ $recordId }}" aria-label="Select {{ $title }}" data-context-selection disabled></td>
                            <td>@include('shared.record-reference', ['reference' => $register->registerReference($kind, $record), 'referenceUrl' => $url, 'referenceClass' => 'register-id-text'])</td>
                            <td class="context-title register-risk-name">
                                <a href="{{ $url }}" title="{{ $title }}"><span class="register-name-text">{{ $title }}</span></a>
                                @if($kind === 'changes' && $record->changing_product)<span class="register-cell-text" title="{{ $record->changing_product }}">{{ $record->changing_product }}</span>@endif
                            </td>
                            @if($kind === 'changes')
                                @php
                                    $category = $register->category($record->category, $categories) ?: '—';
                                    $department = $record->departmentDetails->departmentname ?? ($record->department ?: '—');
                                    $priority = $record->priorityDetails->name ?? ($record->priority ?: '—');
                                    $severity = $record->severity->name ?? '—';
                                    $initiator = $record->initiatorBy->name ?? ($record->initiator ?: '—');
                                @endphp
                                <td><span class="register-cell-text" title="{{ $category }}">{{ $category }}</span></td>
                                <td><span class="register-cell-text" title="{{ $department }}">{{ $department }}</span></td>
                                <td><span class="register-cell-text" title="{{ $priority }}">{{ $priority }}</span></td>
                                <td><span class="register-cell-text" title="{{ $severity }}">{{ $severity }}</span></td>
                                <td title="{{ $initiator }}">@include('shared.people.person', ['person' => $initiator])</td>
                                <td>
                                    @if(preg_match('/(\d+)%$/', $record->action_status ?? '', $progress))
                                        <div class="context-table-progress">
                                            <progress value="{{ $progress[1] }}" max="100" aria-label="Action progress">{{ $progress[1] }}%</progress>
                                            <span>{{ $progress[1] }}%</span>
                                        </div>
                                    @else
                                        <span class="register-cell-text" title="{{ $record->action_status }}">{{ $record->action_status ?: '—' }}</span>
                                    @endif
                                </td>
                            @else
                                @php
                                    $types = $register->category($record->type, []);
                                @endphp
                                <td>
                                    @forelse($types === '' ? [] : explode(', ', $types) as $type)
                                        <span class="status {{ $typeStyles[strtolower($type)] ?? 'status-secondary' }}" title="{{ $type }}">{{ $type }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                @if($kind === 'issues')
                                    <td class="context-issue-description"><span class="register-cell-text" title="{{ $record->issue }}">{{ filled($record->issue) ? $record->issue : '—' }}</span></td>
                                    <td><span class="register-cell-text" title="{{ $record->purpose }}">{{ $record->purpose ?: '—' }}</span></td>
                                    <td><span class="register-cell-text" title="{{ $record->monitoring }}">{{ $record->monitoring ?: '—' }}</span></td>
                                    <td><span class="register-cell-text" title="{{ $record->bias }}">{{ $record->bias ?: '—' }}</span></td>
                                    <td><span class="register-cell-text" title="{{ $record->accountability }}">{{ $record->accountability ?: '—' }}</span></td>
                                    <td>
                                        @if(isset($significanceStyles[$record->significance]))
                                            <span class="status {{ $significanceStyles[$record->significance] }}">{{ $record->significance }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="context-linked-items-cell">
                                        <span class="context-linked-items-pair">
                                            <span class="{{ $record->risk_count ? 'context-linked-risk-count' : 'context-linked-zero' }}"><span class="sr-only">Risks </span>{{ number_format($record->risk_count) }}</span>
                                            <span class="{{ $record->opportunity_count ? 'context-linked-opportunity-count' : 'context-linked-zero' }}"><span class="sr-only">Opportunities </span>{{ number_format($record->opportunity_count) }}</span>
                                        </span>
                                    </td>
                                @else
                                    <td><span class="register-cell-text" title="{{ $record->purpose }}">{{ $record->purpose ?: '—' }}</span></td>
                                    <td class="context-party-requirements">
                                        @if($requirements->isNotEmpty())
                                            <a class="btn btn-sm btn-outline-primary" data-context-preview
                                                href="{{ $url }}#party-requirements"
                                                aria-label="View {{ $requirements->count() }} requirements for {{ $title }}">
                                                {{ $requirements->count() }} {{ \Illuminate\Support\Str::plural('requirement', $requirements->count()) }}
                                            </a>
                                        @else
                                            <span class="context-secondary">No requirements</span>
                                        @endif
                                    </td>
                                    @php
                                        $accountability = $requirements->pluck('accountability')->filter('filled')->unique()->implode(' · ');
                                    @endphp
                                    <td><span class="register-cell-text" title="{{ $accountability }}">{{ $accountability ?: '—' }}</span></td>
                                @endif
                            @endif
                            @if(isset($options['applicability']))
                                @php
                                    $applicability = $requirements->pluck('applicability')->filter('filled')->unique()->implode(' · ');
                                @endphp
                                <td><span class="register-cell-text" title="{{ $applicability }}">{{ $applicability ?: '—' }}</span></td>
                            @endif
                            @if(isset($options['review']))
                                @php
                                    $date = $kind === 'issues' ? $record->next_review_on : $requirements->pluck('next_review_on')->filter()->min();
                                    [$reviewLabel, $reviewTone] = app(\App\Services\ContextReview::class)->schedule($date);
                                @endphp
                                <td>
                                    @if($kind === 'issues' || $requirements->isNotEmpty())
                                        @include('shared.tables.workflow-status', ['workflowStatus' => $reviewLabel, 'workflowTone' => $reviewTone])
                                        @if($date)<small class="d-block">{{ $register->date($date) }}</small>@endif
                                        @if($kind === 'parties' && $date && $requirements->contains('next_review_on', null))
                                            <small class="d-block">Some unscheduled</small>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            <td>@include('user.context.status', ['status' => $record->status])</td>
                            <td class="context-actions-cell">
                                <div class="context-row-actions">
                                    @if($kind !== 'issues' || $access->issueEditor())
                                        <button class="btn {{ $kind === 'changes' ? 'btn-sm btn-outline-primary' : 'register-action-menu' }}" type="button" data-context-menu="context-actions-{{ $recordId }}" aria-expanded="false" aria-label="Actions for {{ $title }}">
                                            @if($kind !== 'changes')
                                                <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                            @else
                                                @include('user.audit.shared.icon', ['auditIcon' => 'more'])
                                            @endif
                                        </button>
                                    @endif
                                    @if(isset($previewTitle[$kind]))
                                        <a class="btn register-view-button" href="{{ $url }}" data-context-preview aria-label="View {{ $title }}" title="{{ $previewTitle[$kind] }}">
                                            @include('user.audit.shared.icon', ['auditIcon' => 'eye'])
                                        </a>
                                    @endif
                                </div>
                                @if($kind !== 'issues' || $access->issueEditor())
                                    <template id="context-actions-{{ $recordId }}">
                                        @include('user.context.actions', ['actionLayout' => 'menu'])
                                    </template>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 2 }}"><p class="register-empty-state">No records match this view. Clear filters to see all records.</p></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="context-pagination">{{ $rows->links() }}</div>
        </div>
    </div>
