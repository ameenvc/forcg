<p class="mail-notice-kicker">{{ $moduleLabel }}</p>

<h1>{{ $heading }}</h1>

@if(!empty($badge))
<span class="mail-notice-badge">{{ $badge }}</span>
@endif

@if(!empty($intro))
<p>{!! nl2br(e($intro)) !!}</p>
@endif

<table class="mail-notice-facts" cellspacing="0" cellpadding="0">
@foreach($facts as $label=>$value)
@if($value !== null && $value !== '')
<tr><th scope="row">{{ $label }}</th> <td>{{ $value }}</td></tr>
@endif
@endforeach
</table>

@component('mail::button',['url'=>$actionUrl])
{{ $actionLabel }}
@endcomponent

<p class="mail-notice-footnote">Sign in to cgbod to open the record or continue the workflow.</p>
