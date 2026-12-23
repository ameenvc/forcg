@foreach(['msg'=>'success','success'=>'success','error'=>'danger'] as $noticeKey=>$noticeTone)
@if(session()->has($noticeKey))
@php
 $noticeText=(string)session($noticeKey);
 $noticeParts=preg_split('/(LEG-[0-9]{6,})/',$noticeText,-1,PREG_SPLIT_DELIM_CAPTURE);
 if($noticeKey==='msg'&&preg_match('/blocked|failed|cannot|not authorized/i',$noticeText))$noticeTone='warning';
@endphp
<div class="alert compliance-notice compliance-notice-{{ $noticeTone }}" role="{{ $noticeTone==='danger'?'alert':'status' }}">
<span class="compliance-notice-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>$noticeTone==='success'?'check':'help'])</span>
<div>
@foreach($noticeParts as $noticePart)
@if(preg_match('/^LEG-([0-9]{6,})$/',$noticePart,$noticeMatch))<a href="{{ route('user.compliance.detail',(int)$noticeMatch[1]) }}">{{ $noticePart }}</a>
@else
{{ $noticePart }}
@endif
@endforeach
</div>
<button type="button" class="compliance-notice-close" data-dismiss="alert" aria-label="Dismiss notification" title="Dismiss notification">×</button>
</div>
@endif
@endforeach
