@php
    $actions = $incident->correctives->sortBy('id');
    $closedActions = $actions->filter(function ($action) {
        return strcasecmp(trim((string) $action->status), 'closed') === 0;
    })->count();
    $detailUrl = route('operational.detail', ['module' => 'incident', 'id' => $incident->id]);
@endphp
<section class="{{ $quickActions ? 'rq-section' : 'record-analysis-card incident-linked-actions mt-3' }}"
    @unless($quickActions) id="corrective-actions" aria-labelledby="corrective-actions-title" @endunless>
    @if($quickActions)
        <h3>Corrective actions</h3>
    @else
        <header class="incident-linked-header">
            <h2 id="corrective-actions-title">Corrective actions</h2>
            @if($incident->canAddCorrective(Auth::user()))
                <a class="btn btn-primary risk-header-button" href="{{ route('incident.corrective.create', [$incident->id, 1]) }}">
                    <i class="fa fa-plus" aria-hidden="true"></i> Add corrective action
                </a>
            @endif
        </header>
    @endif

    @if($actions->isEmpty())
        <p class="{{ $quickActions ? 'text-muted' : 'incident-linked-empty' }}">No corrective actions are linked to this incident.</p>
    @else
        @if($quickActions)
            <p class="text-muted">{{ $actions->count() }} total · {{ $actions->count() - $closedActions }} active · {{ $closedActions }} closed</p>
            <div class="table-responsive">
                <table class="table record-register-table">
                    <thead>
                        <tr>
                            <th scope="col">Issue ID</th>
                            <th scope="col">Action summary</th>
                            <th scope="col">Target date</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
        @else
            <dl class="incident-linked-totals">
                <div><dt>Total actions</dt><dd>{{ $actions->count() }}</dd></div>
                <div><dt>Active</dt><dd>{{ $actions->count() - $closedActions }}</dd></div>
                <div><dt>Closed</dt><dd>{{ $closedActions }}</dd></div>
            </dl>
            <ul class="incident-linked-list list-unstyled">
        @endif

        @foreach($actions as $action)
            @php
                $state = strtolower(trim((string) $action->status));
                $status = in_array($state, ['', 'null', 'open'], true) ? 'Open' : ucfirst($state);
                $tone = $state === 'closed' ? 'success' : 'warning';
                $reference = $action->issueid ?: sprintf('CA-%06d', $action->id);
                $actionUrl = route('corrective.detail', $action->id);
                $summary = trim(html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />', '</p>'], ' ', (string) $action->agreedaction)), ENT_QUOTES, 'UTF-8'));
                if ($summary === '' || strcasecmp($summary, 'null') === 0) {
                    $summary = trim(html_entity_decode(strip_tags((string) $action->observation), ENT_QUOTES, 'UTF-8'));
                }
                $summary = $summary === '' || strcasecmp($summary, 'null') === 0 ? '—' : $summary;
            @endphp
            @if($quickActions)
                <tr>
                    <td><a class="module-record-reference" href="{{ $actionUrl }}">{{ $reference }}</a></td>
                    <td>{{ \Illuminate\Support\Str::limit($summary, 120) }}</td>
                    <td>@include('user.incident._corrective-register-date', ['value' => $action->correction_target_date])</td>
                    <td><span class="status status-{{ $tone }}">{{ $status }}</span></td>
                </tr>
            @else
                <li class="incident-linked-item">
                    <div>
                        <div class="incident-linked-reference">
                            <a class="module-record-reference" href="{{ $actionUrl }}">{{ $reference }} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                            <span class="status status-{{ $tone }}">{{ $status }}</span>
                        </div>
                        <p>{{ $summary }}</p>
                    </div>
                    <dl class="incident-linked-meta">
                        <div>
                            <dt>Target date</dt>
                            <dd>@include('user.incident._corrective-register-date', ['value' => $action->correction_target_date])</dd>
                        </div>
                        <div>
                            <dt>Progress</dt>
                            <dd>@include('user.incident.action-progress', ['issue' => $action])</dd>
                        </div>
                    </dl>
                </li>
            @endif
        @endforeach

        @if($quickActions)
                    </tbody>
                </table>
            </div>
            <a href="{{ $detailUrl }}#corrective-actions">See all corrective action details</a>
        @else
            </ul>
        @endif
    @endif
    @if($quickActions && $incident->canAddCorrective(Auth::user()))
        <a class="btn btn-outline-primary risk-header-button" href="{{ route('incident.corrective.create', [$incident->id, 1]) }}">Add corrective action</a>
    @endif
</section>
