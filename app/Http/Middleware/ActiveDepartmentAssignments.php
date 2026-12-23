<?php

namespace App\Http\Middleware;

use App\Services\DepartmentDirectory;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ActiveDepartmentAssignments
{
    // These endpoints create records. Edit and review endpoints may retain
    // a historical assignment, and register filters can still find it.
    private const CREATE_ACTIONS = [
        'RiskController@insertrisk' => ['riskarea'],
        'RiskController@insertriskopportunity' => ['responsible_department'],
        'OpportunityController@insertopportunity' => ['department', 'responsible_department', 'riskarea'],
        'ObjectivesController@insertobjectives' => ['department'],
        'ObjectivesController@repeatobjectives' => ['department'],
        'MitigationController@store' => ['department_id'],
        'CorrectiveController@insertissue' => ['department', 'correction_department'],
        'ComplianceController@insert' => ['department', 'owner'],
        'ComplianceController@addlicensepermit' => ['department', 'owner'],
        'IncidentReportController@addreportconfirm' => ['department', 'department_id', 'injdept'],
        'ComplaintController@insertcomplaint' => ['department', 'maindept'],
        'HseObservationController@insertissue' => ['department'],
        'NearmissController@insertissue' => ['department'],
        'EmergencyResponseController@insertemergencydetails' => ['department'],
        'EnviaspectsController@adddcr' => ['department'],
        'EnviaspectsController@adddcrr' => ['department'],
        'OhsRiskController@insert' => ['department'],
        'OhsRiskController@insertmore' => ['department'],
        'DocumentController@adddcr' => ['department'],
        'DocumentController@addmasterlist' => ['department'],
        'WasteController@insertwastemaster' => ['department', 'dept'],
        'WasteController@insertwasterequest' => ['department', 'dept'],
        'MaintenanceController@insertt' => ['department'],
        'HrController@insertjob' => ['dept'],
        'ElearningController@addcourse' => ['department', 'departments', 'department_ids'],
        'AuditFocusController@store' => ['department'],
    ];

    public function handle(Request $request, Closure $next)
    {
        $action = class_basename((string) optional($request->route())->getActionName());
        [$controller, $method] = array_pad(explode('@', $action, 2), 2, '');
        $fields = self::CREATE_ACTIONS[$controller.'@'.strtolower($method)] ?? [];
        if ($request->isMethodSafe() || !$fields || !$request->hasAny($fields)) return $next($request);

        $inactive = app(DepartmentDirectory::class)->inactiveChoices();
        foreach ($fields as $field) {
            foreach (Arr::flatten((array) $request->input($field, [])) as $value) {
                if (!is_scalar($value)) continue;
                $token = trim((string) $value);
                if ($token === '') continue;
                $unavailable = $inactive->contains(function ($department) use ($token) {
                    return ctype_digit($token)
                        ? (int) $token === (int) $department->id
                        : strcasecmp($token, $department->departmentname) === 0 || strcasecmp($token, $department->code ?? '') === 0;
                });
                if ($unavailable) {
                    throw ValidationException::withMessages([$field => 'Choose an active department for the new record.']);
                }
            }
        }

        return $next($request);
    }
}
