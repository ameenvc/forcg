@php($exportField = $exportField ?? 'tvalue1')
<div class="module-form-actions mb-3" role="group" aria-label="Register export actions">
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="fnCovertTable('print')">
        <i class="fa fa-print mr-1" aria-hidden="true"></i> Print
    </button>
    <div class="dropdown">
        <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-file-export mr-1" aria-hidden="true"></i> Export
        </button>
        <div class="dropdown-menu">
            <form method="post" action="{{ url('/user/convert/file/'.$exportField) }}">
                @csrf
                <input type="hidden" id="{{ $exportField }}" name="{{ $exportField }}">
                <button type="submit" class="dropdown-item" onclick="return fnCovertTable('pdf')">PDF</button>
            </form>
            <button type="button" class="dropdown-item" onclick="fnCovertTable('excel')">Excel</button>
            <button type="button" class="dropdown-item" onclick="fnCovertTable('word')">Word</button>
        </div>
    </div>
</div>
