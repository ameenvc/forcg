@extends('user.safety.action-response', [
    'safetyModule' => 'hseobservation',
    'isResubmission' => false,
    'record' => $data,
    'reportedBy' => \App\User::where('employeeid', $data->postedby)->value('name') ?: $data->postedby,
])
