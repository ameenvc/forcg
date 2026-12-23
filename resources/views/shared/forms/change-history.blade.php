@php $changeEvents=$changeEvents ?? app(\App\Services\ModuleHistory::class)->forRecord($historyModule,(int)$historyRecordId); @endphp
@php(app(\App\Services\PersonAvatar::class)->prime($changeEvents->pluck('actor')->all()))
@if($changeEvents->count())
<div class="module-change-history"><h3>Change history</h3>
@foreach($changeEvents as $event)
    <article>
        @if(!empty($compactChangeHistory) && count($event->fields))
            <details>
                <summary>
                    <strong>{{ ucwords(str_replace('_', ' ', $event->action)) }}</strong>
                    · @include('shared.people.person', ['person' => $event->actor_type === 'admin' ? ['name' => $event->actor] : $event->actor])
                    · {{ \App\Helpers\SafetyDisplay::auditTimestamp($event->created_at) }}
                    <span class="text-muted">· {{ count($event->fields) }} {{ count($event->fields) === 1 ? 'field changed' : 'fields changed' }}</span>
                </summary>
        @else
            <p>@include('shared.people.person', ['person' => $event->actor_type === 'admin' ? ['name' => $event->actor] : $event->actor]) · {{ !empty($compactChangeHistory) ? \App\Helpers\SafetyDisplay::auditTimestamp($event->created_at) : \Carbon\Carbon::parse($event->created_at)->format('d M Y · H:i') }} <span>{{ ucwords(str_replace('_', ' ', $event->action)) }}</span></p>
        @endif
        @if(count($event->fields))
            @if($historyModule === 'corrective')
                <div class="table-responsive">
                    <table class="table table-sm corrective-history-table mb-0">
                        <thead><tr><th scope="col">Field</th><th scope="col">Previous value</th><th scope="col">Updated value</th></tr></thead>
                        <tbody>
                            @foreach($event->fields as $name => $values)
                                <tr>
                                    <th scope="row">{{ ucwords(str_replace('_', ' ', $name)) }}</th>
                                    @foreach(['before', 'after'] as $side)
                                        @php($value = $values[$side] ?? null)
                                        <td>{{ $value === null || $value === '' ? '—' : (is_scalar($value) ? $value : json_encode($value)) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
            <dl>
                @foreach($event->fields as $name => $values)
                    <div>
                        <dt>{{ ucwords(str_replace('_', ' ', $name)) }}</dt>
                        <dd>
                            <span class="module-old-value">{{ \Illuminate\Support\Str::limit($values['before'] === null ? 'Not set' : (is_scalar($values['before']) ? (string) $values['before'] : json_encode($values['before'])), 300) }}</span>
                            <span aria-label="changed to"> → </span>
                            <span>{{ \Illuminate\Support\Str::limit($values['after'] === null ? 'Not set' : (is_scalar($values['after']) ? (string) $values['after'] : json_encode($values['after'])), 300) }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
            @endif
        @endif
        @if(!empty($compactChangeHistory) && count($event->fields))
            </details>
        @endif
    </article>
@endforeach
</div>
@endif
