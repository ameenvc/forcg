@extends('user.safety.action-response', [
    'safetyModule' => 'nearmiss',
    'isResubmission' => false,
    'record' => $data->first(),
    'reportedBy' => optional($data->first())->postedby,
])
