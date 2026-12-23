@php
 $badgeType=$badgeType??null;
 [$textColor,$backgroundColor]=\App\Services\AuditPresentation::typeColors($badgeType);
@endphp
<span class="audit-status audit-type-badge" title="{{ $badgeType->name??'Type not recorded' }}" style="--audit-type-ink:{{ $textColor }};--audit-type-surface:{{ $backgroundColor }};display:inline-block;padding:4px 8px;border-radius:6px;color:{{ $textColor }};background-color:{{ $backgroundColor }}">{{ $badgeType->name??'Type not recorded' }}</span>
