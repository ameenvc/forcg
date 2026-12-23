@foreach(['session_expired'=>'warning','error'=>'danger','verifyError'=>'danger','resetsuccess'=>'success','msg'=>'success'] as $key=>$tone)
@if(session($key))<div class="auth-notice auth-notice-{{ $tone }}" role="{{ $tone==='success'?'status':'alert' }}">{{ session($key) }}</div>@endif
@endforeach
@if($errors->any())<div class="auth-notice auth-notice-danger" role="alert"><strong>Please check your details.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
