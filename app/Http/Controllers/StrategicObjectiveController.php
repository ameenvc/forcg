<?php

namespace App\Http\Controllers;

use App\Services\StrategicObjectives;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StrategicObjectiveController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin','mfa']);
    }

    private function module(StrategicObjectives $strategy)
    {
        $model = DB::table('modenadisable')->first();
        abort_unless((int) ($model->objectives ?? 0) === 1, 403);
        abort_unless($strategy->ready(), 503, 'Apply the strategic objectives migration.');

        return $model;
    }

    public function index(Request $request, StrategicObjectives $strategy)
    {
        $model = $this->module($strategy);
        $records = $strategyRecords = $strategy->choices();
        $filter = $request->validate(['edit'=>'nullable|integer|min:1','title'=>'nullable|string|max:200','owner'=>'nullable|string|max:150','planning_period'=>'nullable|string|max:25']);
        $selected = Auth::guard('admin')->check() ? $records->get($filter['edit'] ?? null) : null;

        $filterOptions = [];
        foreach (['title','owner'] as $column) {
            $filterOptions[$column] = $strategyRecords->pluck($column)->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE);
            $term = $filter[$column] ?? '';
            if ($term !== '') {
                $records = $records->filter(function ($record) use ($column,$term) {
                    return (string) $record->$column === $term;
                });
            }
        }

        $periods = $strategyRecords->map(function ($record) {
            $start = \Carbon\Carbon::parse($record->planning_start ?? ($record->planning_year.'-01-01'));
            $end = \Carbon\Carbon::parse($record->planning_end ?? ($record->planning_year.'-12-01'));
            return $start->format('M Y').' – '.$end->format('M Y');
        });
        $filterOptions['planning_period'] = $periods->unique()->values();
        if (!empty($filter['planning_period'])) {
            $records = $records->filter(function ($record) use ($periods,$filter) {
                return $periods[$record->id] === $filter['planning_period'];
            });
        }

        $ownerSelectionReady = Schema::hasColumn('strategic_objectives', 'owner_user_id');
        $owners = $ownerSelectionReady && Auth::guard('admin')->check()
            ? User::where('approved', true)->where('is_email_verified', true)->orderBy('name')->orderBy('id')->get(['id','name','email'])
            : collect();
        $measurementCounts = $strategy->measurementCounts($records->keys()->all());
        $linkedCounts = collect($measurementCounts)->map(function ($counts) { return $counts['linked']; });
        return response()->view('user.objectives.strategy', compact('model','records','selected','owners','ownerSelectionReady','measurementCounts','linkedCounts','filter','filterOptions','periods'))
            ->header('Cache-Control','private, no-store');
    }

    public function show(StrategicObjectives $strategy, int $id)
    {
        $model = $this->module($strategy);
        $record = DB::table('strategic_objectives')->where('id',$id)->first();
        abort_unless($record,404);
        $counts = $strategy->measurementCounts([$id])[$id];

        return response()->view('user.objectives.strategy-detail',compact('model','record','counts'))
            ->header('Cache-Control','private, no-store');
    }

    public function linkForm(Request $request, StrategicObjectives $strategy, int $id)
    {
        $model = $this->module($strategy);
        abort_unless(Auth::guard('admin')->check(), 403);
        $record = DB::table('strategic_objectives')->where('id',$id)->first();
        abort_unless($record,404);
        $filters = $request->validate(['q'=>'nullable|string|max:100','department'=>'nullable|integer|min:1']);
        $query = DB::table('objectives as o')
            ->leftJoin('departments as d','d.id','=','o.department')
            ->leftJoin('strategic_objectives as s','s.id','=','o.strategic_objective_id')
            ->select('o.Oid','o.objective_id','o.objectives','o.strategic_objective_id','d.departmentname','s.title as current_strategy');
        if (!empty($filters['department'])) $query->where('o.department',$filters['department']);
        if (!empty($filters['q'])) {
            $term = '%'.strtr(trim($filters['q']),['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $query->where(function ($matches) use ($term) {
                $matches->whereRaw("o.objectives LIKE ? ESCAPE '!'",[$term])
                    ->orWhereRaw("o.objective_id LIKE ? ESCAPE '!'",[$term]);
            });
        }
        $objectives = $query->orderByDesc('o.Oid')->paginate(50)->appends($filters);
        $departments = DB::table('departments')->orderBy('departmentname')->get(['id','departmentname']);

        return response()->view('user.objectives.strategy-link',compact('model','record','objectives','filters','departments'))
            ->header('Cache-Control','private, no-store');
    }

    public function link(Request $request, StrategicObjectives $strategy, int $id)
    {
        $this->module($strategy);
        abort_unless(Auth::guard('admin')->check(),403);
        $data = $request->validate(['objective_ids'=>'required|array|min:1|max:50','objective_ids.*'=>'required|integer|min:1|distinct',
            'move_links'=>'nullable|boolean']);
        $count = DB::transaction(function () use ($id,$data) {
            abort_unless(DB::table('strategic_objectives')->where('id',$id)->lockForUpdate()->first(),404);
            $selection = DB::table('objectives')->whereIn('Oid',$data['objective_ids']);
            $records = (clone $selection)->orderBy('Oid')->lockForUpdate()->get(['Oid','strategic_objective_id']);
            if ($records->count() !== count($data['objective_ids'])) {
                throw ValidationException::withMessages(['objective_ids'=>'One or more selected objectives are unavailable. Refresh the list and try again.']);
            }
            $toLink = $records->filter(function ($record) use ($id) {
                return (int) $record->strategic_objective_id !== $id;
            });
            if (empty($data['move_links']) && $toLink->contains(function ($record) {
                return $record->strategic_objective_id !== null;
            })) {
                throw ValidationException::withMessages(['move_links'=>'Some selected objectives already have a strategic link. Choose whether to move those links.']);
            }

            return $toLink->isEmpty() ? 0 : DB::table('objectives')->whereIn('Oid',$toLink->pluck('Oid'))
                ->update(['strategic_objective_id'=>$id]);
        });

        return redirect()->route('objectives.strategy')->with('msg',
            $count ? $count.' objective'.($count === 1 ? ' linked.' : 's linked.') : 'The selected objectives are already linked.');
    }

    public function save(Request $request, StrategicObjectives $strategy, $id = null)
    {
        $this->module($strategy);
        abort_unless(Auth::guard('admin')->check(), 403);
        $existing = $id === null ? null : DB::table('strategic_objectives')->where('id', $id)->first();
        abort_if($id !== null && !$existing, 404);
        $periodReady = Schema::hasColumn('strategic_objectives', 'planning_start');
        $data = $request->validate(['title'=>'required|string|max:200',
            'assessment'=>'nullable|string|max:4000'] + ($periodReady
            ? ['planning_start'=>'required|date_format:Y-m','planning_end'=>'required|date_format:Y-m|after_or_equal:planning_start']
            : ['planning_year'=>'required|integer|between:1900,9998']));
        if ($periodReady) {
            $year = (int) substr($data['planning_start'],0,4);
            if ($year < 1900 || (int) substr($data['planning_end'],0,4) > 9998) {
                throw \Illuminate\Validation\ValidationException::withMessages(['planning_start'=>'Choose a planning period between 1900 and 9998.']);
            }
            $data['planning_year'] = $year;
            $data['planning_start'] .= '-01';
            $data['planning_end'] .= '-01';
        }
        $data['owner'] = $existing->owner ?? '';
        if (Schema::hasColumn('strategic_objectives', 'owner_user_id') && $request->exists('owner_user_id')) {
            $selection = $request->validate(['owner_user_id'=>['nullable','integer',
                Rule::exists('users','id')->where('approved',true)->where('is_email_verified',true)->whereNull('deleted_at')]]);
            $owner = !empty($selection['owner_user_id']) ? User::findOrFail($selection['owner_user_id']) : null;
            $data['owner_user_id'] = $owner->id ?? null;
            $data['owner'] = $owner ? mb_substr($owner->name,0,150) : '';
        }
        $data['updated_at'] = now();

        if ($id === null) {
            DB::table('strategic_objectives')->insert($data + ['created_at'=>now()]);
        } else {
            DB::table('strategic_objectives')->where('id', $id)->update($data);
        }

        return redirect()->route('objectives.strategy')->with('msg','Strategic objective saved.');
    }
}
