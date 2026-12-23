@if($errors->any())
<div class="alert alert-danger audit-error-summary" role="alert" tabindex="-1"><strong>Your changes have not been saved. Check these fields:</strong><ul>
@foreach($errors->getMessages() as $field=>$messages)@foreach($messages as $message)<li><a href="#" data-audit-error-field="{{ $field }}">{{ $message }}</a></li>@endforeach @endforeach
</ul></div>
<script type="application/json" data-audit-old-answers>{!! json_encode(array_intersect_key(session()->getOldInput(),array_flip(['items_verified_new','conformance','remarks'])),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endif
