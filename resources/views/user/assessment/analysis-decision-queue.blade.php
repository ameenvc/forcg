<section class="assessment-insights-panel assessment-insights-section">
            <h2>Assessments needing attention</h2>
            <p>Oldest assessments in the current scope that need review{{ $environmental ? ', approval' : '' }} or changes.</p>
            <div class="assessment-decision-queue">
                @forelse($priority['queue'] as $entry)
                    <a href="{{ route($environmental ? 'enviaspects.assessment' : 'ohsrisk.assessment', ['assessmentId' => $entry->id]) }}">
                        <span><strong>{{ $entry->activity ?: 'Untitled assessment' }}</strong><small>{{ $priority['departments'][$entry->department] ?? 'Unassigned' }} · {{ $entry->created ?? 'Date unavailable' }}</small></span>
                        @include('shared.tables.workflow-status', ['workflowStatus' => $environmental && $entry->stage === 'Reviewed' ? 'Awaiting approval' : $entry->stage])
                    </a>
                @empty
                    <p class="assessment-insights-empty">No decisions in this scope.</p>
                @endforelse
            </div>
        </section>
