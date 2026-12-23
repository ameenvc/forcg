@if(($vendorCorrectives ?? collect())->isNotEmpty())
    <section class="admin-home-panel mb-3" aria-label="Open vendor corrective actions">
        <h3 class="h5">Open corrective actions</h3>
        <ul class="mb-0">
            @foreach($vendorCorrectives as $action)
                <li><a href="{{ route('corrective.detail', $action->id) }}">{{ $action->issueid }} · {{ $action->title }}</a>
                    @if($action->correction_target_date)<small>Due {{ \App\Helpers\SafetyDisplay::date($action->correction_target_date) }}</small>@endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
