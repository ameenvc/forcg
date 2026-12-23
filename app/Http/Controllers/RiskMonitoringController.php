<?php
namespace App\Http\Controllers;

use App\Risk;
use App\Services\ModuleWorkflowAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Common layout, module and directory contract for risk monitoring screens. */
abstract class RiskMonitoringController extends Controller
{
    protected $module;

    public function __construct()
    {
        $this->middleware(['auth:web,admin','mfa']);
        $this->middleware(function ($request, $next) {
            $this->module=DB::table('modenadisable')->first();
            abort_unless($this->module && (int)($this->module->riskmanagement??0)===1,403);
            return $next($request);
        });
    }

    protected function page(string $name,array $data)
    {
        return view($name,$data)->with('model',$this->module??DB::table('modenadisable')->first());
    }

    protected function owners()
    {
        $query=DB::table('users')->whereNull('deleted_at');
        foreach(['approved','is_email_verified'] as $column) {
            if(Schema::hasColumn('users',$column)) $query->where($column,true);
        }
        return $query->orderBy('name')->get(['id','name']);
    }

    protected function risk($id)
    {
        return Risk::where('Rid',$id)->firstOrFail();
    }

    protected function manage($risk)
    {
        abort_unless($risk->action_status!=='Closed' && app(ModuleWorkflowAccess::class)->risk($risk,'edit'),403);
    }
}
