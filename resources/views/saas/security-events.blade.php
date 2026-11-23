@extends('saas.layout')
@section('title', 'Security events · CGBOD')
@section('content')
<div class="saas-page-heading"><div><span class="saas-eyebrow">PLATFORM SECURITY</span><h1>Security events</h1><p>Administrator authentication and access changes. Secrets and verification codes are excluded.</p></div></div><div class="block block-rounded"><div class="table-responsive"><table class="table"><thead><tr><th>Time</th><th>Event</th><th>Actor ID</th><th>Subject ID</th><th>IP</th><th>Details</th></tr></thead><tbody>@forelse($events as $event)<tr><td class="text-nowrap">{{ $event->created_at }}</td><td>{{ str_replace('_', ' ', $event->event) }}</td><td>{{ $event->actor_id ?? 'Server operator' }}</td><td>{{ $event->subject_id ?? '—' }}</td><td>{{ $event->ip ?? '—' }}</td><td class="text-break">{{ $event->details }}</td></tr>@empty<tr><td colspan="6">No security events yet.</td></tr>@endforelse</tbody></table></div><div class="block-content">{{ $events->links() }}</div></div>
@endsection
