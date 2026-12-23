<div id="viewModal{{ $d->id }}" class="modal fade risk-quick-view compliance-licence-preview" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="licence-title-{{ $d->id }}">
<div class="modal-dialog modal-lg"><div class="modal-content">
<header class="modal-header"><div><span class="risk-detail-eyebrow">LICENCE / PERMIT</span><h2 class="modal-title" id="licence-title-{{ $d->id }}">{{ $d->name }}</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close details">×</button></header>
<div class="modal-body rq-body">
<section class="rq-section"><h3>Licence overview</h3><dl class="rq-facts">
@foreach(['Reference'=>$d->compliance_auth_id,'Licence number'=>$d->licensenumber,'Status'=>$d->status,'Effective date'=>\App\Services\AuditPresentation::date($d->effectivedate),'Expiry date'=>\App\Services\AuditPresentation::date($d->expirydate),'Renewal notification interval'=>$d->frequency] as $label=>$value)<div><dt>{{ $label }}</dt><dd>@if($label==='Status')<span class="status {{ ['Expired'=>'status-red','Active'=>'status-success','Near to expiry'=>'status-warning'][$d->status]??'status-gray' }}">{{ $value?:'Not recorded' }}</span>@else{{ $value?:'Not recorded' }}@endif</dd></div>@endforeach
</dl></section>
<section class="rq-section"><h3>Responsible people</h3><div class="compliance-preview-people">@forelse(\App\User::whereIn('id',array_filter(explode(',',(string)$d->responsible)))->get() as $person)@include('user.compliance.shared.person',['person'=>$person])@empty<p class="rq-prose">Not assigned</p>@endforelse</div></section>
@foreach(['Renewal requirements'=>$d->renewal_requirements,'Associated regulations'=>$d->associated_regulations] as $label=>$text)<section class="rq-section"><h3>{{ $label }}</h3><p class="rq-prose">{{ trim(html_entity_decode(strip_tags(preg_replace('/<\s*br\s*\/?>|<\/p>/i',"\n",(string)$text)),ENT_QUOTES,'UTF-8'))?:'Not recorded' }}</p></section>@endforeach
<section class="rq-section"><h3>Attachments</h3>@include('user.compliance.shared.licence-files',['licence'=>$d,'removable'=>false])</section>
<section class="rq-section"><h3>Record history</h3><dl class="rq-facts">
@foreach(['Added by'=>\App\User::where('id',$d->postedby)->value('name'),'Added date'=>\App\Services\AuditPresentation::date($d->created_at),'Updated by'=>\App\User::where('id',$d->updatedby)->value('name'),'Renewed by'=>\App\User::where('id',$d->renewedby)->value('name'),'Renewed date'=>\App\Services\AuditPresentation::date($d->renewed_at)] as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value?:'Not recorded' }}</dd></div>@endforeach
</dl></section>
</div><footer class="modal-footer rq-footer"><button type="button" class="btn rq-button" data-dismiss="modal">Close</button></footer>
</div></div></div>
