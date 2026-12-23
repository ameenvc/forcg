@component('mail::message', ['workflowModule' => 'compliance'])
@include('emails.shared.workflow-notice', [
    'moduleLabel' => 'Compliance Management',
    'heading' => $data['item'] ?? 'Licence or permit renewal',
    'badge' => $data['status'] ?? null,
    'intro' => $data['email_content'] ?? null,
    'facts' => [
        'Compliance ID' => $data['cid'] ?? null,
        'Licence or permit ID' => $data['licenseid'] ?? null,
        'Name' => $data['name'] ?? null,
        'Licence number' => $data['licensenumber'] ?? null,
        'Expiry date' => $data['expirydate'] ?? null,
        'Expiry status' => $data['status'] ?? null,
    ],
    'actionUrl' => app(\App\Services\NotificationRecordLinks::class)->url('licenses', $data),
    'actionLabel' => 'View licences & permits',
])
@endcomponent
