<details class="assessment-matrix-disclosure assessment-matrix-compact assessment-matrix-toolbar">
    <summary class="btn btn-outline-primary risk-header-button">{{ $environmental ? 'Significance scoring matrix' : 'Risk matrix' }}</summary>
    @include('user.assessment.matrix', ['compactMatrix' => true])
</details>
