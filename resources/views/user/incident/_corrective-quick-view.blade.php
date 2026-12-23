<div class="modal fade risk-quick-view" id="incident-action-{{ $issue->id }}" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="incident-action-title-{{ $issue->id }}">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            @include('user.record-workflow.quick-view-heading', [
                'quickViewLabel' => 'Incident corrective action · ' . $issue->issueid,
                'quickViewTitle' => $title ?: $issue->issueid,
                'quickViewTitleId' => 'incident-action-title-' . $issue->id,
            ])
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Action overview</h3>
                    <dl class="rq-facts">
                        <div><dt>Issue ID</dt><dd><span class="module-record-reference">{{ $issue->issueid }}</span></dd></div>
                        @if($incident)
                            <div><dt>Related incident</dt><dd><a href="{{ route('operational.detail', ['module' => 'incident', 'id' => $incident->id]) }}#corrective-actions">{{ $title }}</a></dd></div>
                        @endif
                        <div><dt>Department</dt><dd>{{ optional($issue->dept)->departmentname ?: '—' }}</dd></div>
                        <div><dt>Type</dt><dd>@include('shared.record-rating', ['rating'=>$rating])</dd></div>
                        <div><dt>Target date</dt><dd>@include('user.incident._corrective-register-date', ['value'=>$issue->correction_target_date])</dd></div>
                        <div><dt>Status</dt><dd>{{ $stateLabel }}</dd></div>
                    </dl>
                </section>
                <section class="rq-section">
                    <h3>Observation and response</h3>
                    <dl class="rq-facts rq-two">
                        @foreach(['Observation'=>$issue->observation, 'Agreed action'=>$issue->agreedaction, 'Correction'=>$issue->correction, 'Root cause'=>$issue->rootcause, 'Corrective action'=>$issue->correctiveaction] as $label => $value)
                            <div><dt>{{ $label }}</dt><dd class="rq-prose">{{ trim(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], "\n", (string) $value))) ?: '—' }}</dd></div>
                        @endforeach
                    </dl>
                </section>
                @if($incident && ($incident->attachmentby_reporter || $incident->attachmentby_reviewer))
                    <section class="rq-section">
                        <h3>Attachments</h3>
                        @foreach(['Reporter'=>$incident->attachmentby_reporter, 'Reviewer'=>$incident->attachmentby_reviewer] as $source => $fileList)
                            <div class="rq-tags">
                                @foreach(array_filter(array_map('trim', explode(',', (string) $fileList))) as $filename)
                                    <a href="{{ asset('storage/IncidentFiles/' . rawurlencode(str_replace('/', '_', $incident->report_no)) . '/' . rawurlencode($filename)) }}" download>{{ $source }} · {{ $filename }}</a>
                                @endforeach
                            </div>
                        @endforeach
                    </section>
                @endif
                <section class="rq-section">
                    <h3>Review notes</h3>
                    @include('user.incident._quick-view-facts', ['facts'=>['Notes'=>strip_tags((string) $issue->remarks),'Action review notes'=>strip_tags((string) $issue->action_remarks)]])
                </section>
                <section class="rq-section">
                    <h3>Record history</h3>
                    @include('user.incident._quick-view-facts', ['facts'=>[
                        'Posted by'=>optional($issue->postedByCorrective)->name, 'Added on'=>$issue->postdate, 'Last reviewed'=>$issue->updated_at,
                        'Approved by'=>optional($issue->approvedByCorrective)->name, 'Issue closed by'=>optional($issue->closedByCorrective)->name,
                    ]])
                </section>
            </div>
            <footer class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                @if($editStep)<a class="btn rq-button" href="{{ $editStep['href'] }}">{{ $editStep['label'] }}</a>@endif
                <a class="btn rq-button rq-primary" href="{{ $detailUrl }}">Open in Corrective Actions</a>
            </footer>
        </div>
    </div>
</div>
