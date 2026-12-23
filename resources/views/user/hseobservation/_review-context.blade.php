<section class="safety-response-card">
    <h2>{{ $data->title ?: 'Observation details' }}</h2>
    <dl class="safety-response-facts">
        @foreach(['Record ID' => $data->register_reference, 'Department' => $data->departmentHse->departmentname ?? $data->department,
            'Reported by' => $data->getRelations()['postedBy']->name ?? $data->postedby,
            'Category' => $data->categoryName, 'Responsible person' => $data->responsible->name ?? $data->responsibility,
            'Due date' => \App\Helpers\SafetyDisplay::date($data->duedate), 'Status' => \App\Helpers\SafetyDisplay::stage($data->processstage),
            'Implementation' => $data->impl_status] as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
        @endforeach
    </dl>
    <div class="safety-response-notes safety-description-stack">
        @foreach(['Observation' => $data->observation, 'Recommended action' => $data->agreedaction] as $label => $value)
            <div><h3>{{ $label }}</h3><p>{{ trim(strip_tags($value ?? '')) ?: '—' }}</p></div>
        @endforeach
    </div>
</section>
