@php
    $canEdit = Gate::allows('edit-corrective') || Gate::allows('edit-all');
    $workQueue = app(\App\Services\CorrectiveWorkQueue::class);
@endphp
<div class="content">
    <div class="block block-rounded">
        <div class="block-content block-content-full">
            <table class="table table-bordered table-vcenter js-dataTable-full record-register-table incident-action-register" data-operational-register="actions">
                <thead>
                    <tr>
                        <th scope="col" data-record-column="reference">Record ID</th>
                        <th scope="col">Issue ID</th>
                        <th scope="col" data-record-column="title">Incident title</th>
                        <th scope="col" data-record-rating>Type</th>
                        <th scope="col">Department</th>
                        <th scope="col">Incident date</th>
                        <th scope="col">Injured person</th>
                        <th scope="col">Added on</th>
                        <th scope="col">{{ $closedRegister ? 'Closed on' : 'Target date' }}</th>
                        @unless($closedRegister)<th scope="col">Status</th>@endunless
                        <th scope="col">Implementation status</th>
                        <th scope="col" data-record-row-actions data-orderable="false" data-searchable="false">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($corrections as $issue)
                        @php
                            $incident = $issue->incidentReport;
                            $title = $incident ? \App\Services\IncidentTitles::forActionRegister($incident) : $issue->title;
                            $rating = in_array(strtolower((string) $issue->type), ['high','moderate','medium','low'], true)
                                ? $issue->type : (optional($issue->typ)->name ?? $issue->type);
                            $state = strtolower(trim((string) $issue->status));
                            $stateLabel = in_array($state, ['', 'null', 'open'], true) ? 'Open' : ucfirst($state);
                            $editStep = $closedRegister ? null : $workQueue->editStep($issue, Auth::user(), $canEdit);
                            $detailUrl = route('corrective.detail', $issue->id);
                        @endphp
                        <tr>
                            <td><span class="module-record-reference">{{ sprintf('ICA-%06d', $issue->id) }}</span></td>
                            <td><a class="module-record-reference" href="{{ $detailUrl }}">{{ $issue->issueid }}</a></td>
                            <td class="module-col-title">
                                @if($incident)
                                    <a class="record-operational-title" href="{{ route('operational.detail', ['module'=>'incident','id'=>$incident->id]) }}#corrective-actions">{{ $title }}</a>
                                @else
                                    {{ $title ?: '—' }}
                                @endif
                            </td>
                            <td>@include('shared.record-rating', ['rating'=>$rating])</td>
                            <td>{{ optional($issue->dept)->departmentname ?: '—' }}</td>
                            @include('user.incident._corrective-register-date', ['value'=>$incident->incidentdate ?? null, 'asCell'=>true])
                            <td>{{ $incident->injuredperson ?? '—' }}</td>
                            @include('user.incident._corrective-register-date', ['value'=>$issue->postdate, 'asCell'=>true])
                            @include('user.incident._corrective-register-date', ['value'=>$closedRegister ? $issue->closed : $issue->correction_target_date, 'asCell'=>true])
                            @unless($closedRegister)
                                <td><span class="status status-{{ $state === 'closed' ? 'success' : 'warning' }}">{{ $stateLabel }}</span></td>
                            @endunless
                            <td>@include('user.incident.action-progress')</td>
                            <td class="register-row-actions">
                                <div class="btn-group">
                                    <button type="button" class="btn register-action-menu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $issue->issueid }}">
                                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if($editStep)
                                            <a class="dropdown-item" href="{{ $editStep['href'] }}"><i class="far fa-edit" aria-hidden="true"></i> {{ $editStep['label'] }}</a>
                                        @endif
                                        <a class="dropdown-item" href="{{ $detailUrl }}">Open in Corrective Actions</a>
                                    </div>
                                    <button type="button" class="btn register-view-button" data-toggle="modal" data-target="#incident-action-{{ $issue->id }}"
                                            aria-haspopup="dialog" aria-label="View corrective action {{ $issue->issueid }}" title="Quick view">
                                        <i class="far fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                @include('user.incident._corrective-quick-view')
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
