<details class="register-menu safety-register-export" data-safety-export>
    <summary>
        @include('user.audit.shared.icon', ['auditIcon' => 'download']) Export
        <i class="fa fa-chevron-down" aria-hidden="true"></i>
    </summary>
    <div class="register-menu-body">
        <small data-safety-export-scope>Exports matching records across all pages.</small>
        <form method="post" data-safety-export-form>
            @csrf
            <input type="hidden" name="ids" data-safety-export-ids>
            <input type="hidden" name="scope" value="{{ $safetyPage }}">
            @foreach(['pdf' => 'PDF document', 'excel' => 'Excel workbook', 'word' => 'Word document', 'print' => 'Print preview'] as $format => $label)
                <button type="submit" class="safety-export-format"
                    formaction="{{ route($safetyModule . '.export', $format) }}"
                    @if($format === 'print') formtarget="_blank" @endif>{{ $label }}</button>
            @endforeach
        </form>
    </div>
    <span class="sr-only" role="status" data-safety-export-message></span>
</details>
