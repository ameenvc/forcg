@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Request objective improvements','objectivePageKind'=>'form'])
<div class="content objective-module-page objective-form-page risk-form-page"><div class="block block-rounded"><div class="block-content">
 @include('shared.forms.submission-errors')
 <form class="objective-module-form risk-module-form" action="{{ route('rejecting',['type'=>$type]) }}" method="post">@csrf<input type="hidden" name="id" value="{{ $id }}">
 <div class="form-group"><label>Objective reference</label><p>{{ $id }}</p></div>
 <div class="form-group">
  <label for="objective-improvement-request">Changes required <span class="text-danger">*</span></label>
  <textarea class="form-control" id="objective-improvement-request" name="{{ $decisionField }}" required maxlength="4000">{{ old($decisionField) }}</textarea>
 </div>
 <div class="risk-form-actions"><a class="btn btn-outline-primary" href="{{ route('objectives.portfolio') }}">Cancel</a><button class="btn btn-primary" type="submit">Request improvements</button></div>
 </form>
</div></div></div>
</div>
@endsection
