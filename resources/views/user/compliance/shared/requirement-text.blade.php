@php
 // Reflow imported line wraps while retaining numbered points and blank-line paragraphs.
 $requirementParagraphs=preg_split('/\R\h*(?=\d+[.)]\h)|(?:\R\h*){2,}/u',trim((string)($requirementText?:'Not recorded')));
@endphp
<div class="compliance-requirement-text">
@foreach($requirementParagraphs as $paragraph)
<p>{{ preg_replace('/\s+/u',' ',trim($paragraph)) }}</p>
@endforeach
</div>
