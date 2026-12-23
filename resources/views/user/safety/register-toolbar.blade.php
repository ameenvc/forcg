<div class="safety-register-tools" data-safety-toolbar hidden>
    <div class="register-toolbar">
        <label class="register-search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <span class="sr-only">Search records</span>
            <input type="search" data-safety-search placeholder="{{ $safetyPage === 'closedissue' ? 'Search closed titles or IDs…' : 'Search titles, IDs, or owners…' }}" autocomplete="off">
        </label>
        <div class="register-toolbar-actions">
            <button type="button" id="risk-register-ai-toggle" class="btn btn-primary" aria-expanded="false" aria-controls="risk-register-ai">
                <i class="fa fa-magic mr-1" aria-hidden="true"></i>AI review
            </button>
            <details class="register-menu">
                <summary>Columns <i class="fa fa-chevron-down ml-1" aria-hidden="true"></i></summary>
                <div class="register-menu-body module-column-choices" data-safety-columns></div>
            </details>
            @include('user.safety.register-export')
        </div>
    </div>
    <div class="register-view-options">
        <nav class="register-rating-tabs" aria-label="Rating filters" data-safety-ratings></nav>
        <span class="safety-match-count sr-only" data-safety-count aria-live="polite"></span>
        <button type="button" data-safety-reset hidden>Clear filters</button>
        <label class="module-toolbar-sort" hidden>Sort
            <select data-safety-sort>
                <option value="default">Default order</option>
                <option value="rating">Highest rating</option>
                <option value="title">Title A–Z</option>
                <option value="latest">Latest reference</option>
            </select>
        </label>
        <label>Rows
            <select data-safety-length>
                @foreach([25, 50, 75, 100, 1000] as $length)<option value="{{ $length }}">{{ $length }}</option>@endforeach
            </select>
        </label>
    </div>
    <div class="register-selection-bar" data-safety-selection hidden>
        <strong data-safety-selected-count></strong>
        <button type="button" class="btn register-secondary" data-safety-clear-selection>Clear selection</button>
    </div>
    @include('user.risks.register-ai', [
        'registerAiUrl' => route($safetyModule . '.ai-review'),
        'registerAiRecords' => $safetyModule === 'hseobservation' ? 'observations' : 'near misses',
    ])
</div>
