<?php

namespace App\Http\Middleware;

use App\Services\RecordClosure;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RecordChangeHistory
{
    private const FIELDS = [
        'status', 'processstage', 'actionstatus', 'impl_status', 'responsibility',
        'correction_responsibility', 'department', 'correction_department', 'dept',
        'correction_target_date', 'target_date', 'investigation_date', 'duedate', 'tardate',
        'team_lead_id', 'correction_status', 'percent_status', 'average_percent',
        'opportunityapprover_id', 'closurereviewer_id', 'impact', 'likelihood', 'benefit',
    ];

    public function handle(Request $request, Closure $next, string $module, string $key)
    {
        $id = $request->input($key) ?? $request->route($key);
        if (!is_scalar($id) || !ctype_digit((string) $id) || !Schema::hasTable('module_workflow_events')) {
            return $next($request);
        }

        $record = DB::table($module)->where('id', $id);
        $before = (array) $record->first();
        $response = $next($request);
        if ($before && $response->getStatusCode() < 400) {
            $after = array_intersect_key((array) $record->first(), array_flip(self::FIELDS));
            if ($after && array_intersect_key($before, $after) !== $after) {
                $reason = $request->input('reason') ?? $request->input('remarks');
                if (is_string($reason) && trim($reason) !== '') {
                    $after['change_reason'] = mb_substr($reason, 0, 2000);
                }
                $action = $request->route()->getActionMethod();
                app(RecordClosure::class)->history($request, $module, (int) $id, $action, $before, $after);
            }
        }
        return $response;
    }
}
