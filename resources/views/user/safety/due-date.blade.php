@php($timestamp = $dueDate ? strtotime($dueDate) : false)
<td class="safety-date-cell" data-order="{{ $timestamp === false ? '' : $timestamp }}">
    @if($timestamp === false)
        <span class="register-muted">—</span>
    @else
        <time datetime="{{ date('Y-m-d', $timestamp) }}">{{ date('d M Y', $timestamp) }}</time>
        @if(!empty($showOverdue) && date('Y-m-d', $timestamp) < now()->timezone('Asia/Riyadh')->toDateString())
            <span class="safety-overdue-tag">Overdue</span>
        @endif
    @endif
</td>
