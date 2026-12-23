@extends('user.safety.action-response', [
    'safetyModule' => 'nearmiss',
    'isResubmission' => true,
    'record' => $data->first(),
    'reportedBy' => optional($data->first())->postedby,
])
