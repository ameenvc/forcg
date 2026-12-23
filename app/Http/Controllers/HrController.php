<?php

namespace App\Http\Controllers;

use App\EmployeeDetails;
use App\HrJob;
use App\Hrtraining;
use App\Services\PageLoadCounter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HrController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
        $this->middleware(function ($request, $next) {
            abort_unless(auth('admin')->check() || Gate::any(['hr-all-pages', 'enable-all']), 403);
            abort_unless((int) DB::table('modenadisable')->value('hr') === 1, 403);
            return $next($request);
        });
    }

    public function register()
    {
        app(PageLoadCounter::class)->record('hr');

        return $this->page('register', [
            'data' => HrJob::with('department')->latest('id')->get(),
            'canManage' => $this->canManage(),
        ]);
    }

    public function jobsearch(Request $request)
    {
        $keyword = $request->validate(['keyword' => 'nullable|string|max:200'])['keyword'] ?? '';
        return redirect()->route('hr.register', ['keyword' => $keyword]);
    }

    public function addjob()
    {
        return $this->jobForm(null);
    }

    public function editJob(HrJob $job)
    {
        return $this->jobForm($job);
    }

    private function jobForm(?HrJob $job)
    {
        return $this->page('addjob', [
            'job' => $job,
            'departments' => DB::table('departments')->orderBy('departmentname')->get(),
            'automaticCode' => !$job && DB::table('jobcode')->value('code') === 'AutoGenerate JobCode',
        ]);
    }

    public function insertjob(Request $request)
    {
        return $this->saveJob($request);
    }

    public function updateJob(Request $request, HrJob $job)
    {
        return $this->saveJob($request, $job);
    }

    private function saveJob(Request $request, ?HrJob $job = null)
    {
        $input = $request->validate([
            'pos_title' => 'required|string|max:255', 'report' => 'required|string|max:255',
            'dept' => 'required|integer|exists:departments,id',
            'code' => 'nullable|string|max:255', 'respo' => 'required|string|max:2000',
            'auth' => 'nullable|string|max:2000', 'account' => 'nullable|string|max:2000',
            'hse' => 'nullable|string|max:2000', 'internal' => 'nullable|string|max:255',
            'external' => 'nullable|string|max:255', 'qual' => 'nullable|string|max:255',
            'skills' => 'nullable|string|max:255', 'exp' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($input, $request, $job) {
            $settings = DB::table('jobcode')->lockForUpdate()->first();
            if (!$job && ($settings->code ?? null) === 'AutoGenerate JobCode') {
                $code = max(9999, (int) DB::table('hr_job')->latest('id')->value('job_code')) + 1;
                while (DB::table('hr_job')->where('job_code', (string) $code)->exists()) {
                    $code++;
                }
            } else {
                $code = $input['code'] ?? null;
                $duplicate = DB::table('hr_job')->where('job_code', $code);
                if ($job) $duplicate->where('id', '!=', $job->id);
                if ($code === null || ((!$job || $code !== $job->job_code) && $duplicate->exists())) {
                    throw ValidationException::withMessages(['code' => 'Enter a unique job code.']);
                }
            }
            $fields = [
                'position_title' => $input['pos_title'], 'reports_to' => $input['report'],
                'dept' => $input['dept'], 'job_code' => $code, 'responsibilities' => $input['respo'],
                'job_authorities' => $input['auth'] ?? '', 'accountabilities' => $input['account'] ?? '',
                'hse' => $input['hse'] ?? '', 'internal' => $input['internal'] ?? '', 'external' => $input['external'] ?? '',
                'min_qual' => $input['qual'] ?? '', 'training_skills' => $input['skills'] ?? '',
                'min_exp' => $input['exp'] ?? '', 'prepared_on' => today()->toDateString(),
            ];
            if ($job) {
                abort_unless(DB::table('hr_job')->where('id', $job->id)->lockForUpdate()->first(), 404);
                DB::table('hr_job')->where('id', $job->id)->update($fields + ['updated_at' => now()]);
                $this->logActivity($request, 'Job description updated (record '.$job->id.').');
            } else {
                DB::table('hr_job')->insert($fields + ['created_at' => now(), 'added_by' => $request->user()->employeeid]);
            }
        });

        return redirect()->route('hr.register')->with('msg', $job ? 'Job description updated.' : 'Job description added.');
    }

    public function tregister()
    {
        $sessions = Hrtraining::latest('id')->get();
        $employees = $this->employees();
        $byId = $employees->keyBy('id');
        $byNumber = $employees->keyBy('emp_number');
        $participants = collect();
        $counts = ['All sessions' => $sessions->count(), 'Scheduled' => 0, 'Awaiting evaluation' => 0, 'Evaluated' => 0, 'Date missing' => 0];

        foreach ($sessions as $training) {
            $date = $this->dateInput($training->periods);
            $training->hr_state = $this->trainingState($training->status, $date);
            $counts[$training->hr_state]++;

            $ids = explode(',', (string) $training->employee_id);
            $numbers = explode(',', (string) $training->emp_number);
            $names = explode(',', (string) $training->emp_name);
            $positions = explode(',', (string) $training->position);
            $people = collect();
            foreach (range(0, max(count($ids), count($numbers), count($names)) - 1) as $index) {
                $id = trim($ids[$index] ?? '');
                $number = trim($numbers[$index] ?? '');
                $name = trim($names[$index] ?? '');
                $employee = $byId->get($id) ?? $byNumber->get($number);
                if (!$employee && $number === '' && ($name === '' || strtolower($name) === 'null')) {
                    continue;
                }
                $people->push([
                    'name' => $employee->emp_name ?? ($name ?: 'Participant unavailable'),
                    'number' => $employee->emp_number ?? $number,
                    'position' => $employee->emp_position ?? ($positions[$index] ?? ''),
                    'department' => $employee->department_label ?? '',
                ]);
            }
            $participants->put($training->id, $people);
        }

        return $this->page('trainingregister', [
            'data1' => $sessions, 'participants' => $participants, 'trainingStates' => $counts,
            'canManage' => $this->canManage(), 'canManageQuestions' => $this->canManageQuestions(),
        ]);
    }

    public function employeelist()
    {
        $employees = $this->employees();
        $trainingHistory = collect();
        $idsByNumber = $employees->pluck('id', 'emp_number');
        $knownIds = $employees->keyBy('id');
        $sessions = DB::table('hr_training')->orderByDesc('periods')->orderByDesc('id')
            ->get(['id', 'employee_id', 'emp_number', 'training_title', 'periods', 'status']);

        foreach ($sessions as $session) {
            $session->hr_state = $this->trainingState($session->status, $this->dateInput($session->periods));
            $ids = array_map('trim', explode(',', (string) $session->employee_id));
            $numbers = array_map('trim', explode(',', (string) $session->emp_number));
            $employeeIds = [];
            foreach (range(0, max(count($ids), count($numbers)) - 1) as $index) {
                $id = $ids[$index] ?? '';
                $id = $knownIds->has($id) ? $id : $idsByNumber->get($numbers[$index] ?? '');
                if ($id) $employeeIds[$id] = $id;
            }
            foreach ($employeeIds as $id) {
                if (!$trainingHistory->has($id)) $trainingHistory->put($id, collect());
                $trainingHistory->get($id)->push($session);
            }
        }

        return $this->page('employeelist_register', ['data' => $employees, 'trainingHistory' => $trainingHistory]);
    }

    public function emplist()
    {
        return redirect('/user/employeelist');
    }

    public function addtraining()
    {
        return $this->trainingForm(null);
    }

    public function edittraining(Request $request)
    {
        return $this->trainingForm($this->training($request));
    }

    private function trainingForm(?Hrtraining $training)
    {
        return $this->page('training-form', [
            'training' => $training, 'employees' => $this->employees(),
            'trainingDate' => $this->dateInput($training->periods ?? null),
        ]);
    }

    public function inserttraining(Request $request)
    {
        return $this->saveTraining($request);
    }

    public function updatetraining(Request $request)
    {
        $id = $request->validate(['editid' => 'required|integer|min:1'])['editid'];
        return $this->saveTraining($request, Hrtraining::findOrFail($id));
    }

    private function saveTraining(Request $request, ?Hrtraining $training = null)
    {
        $storedNumbers = array_values(array_filter(array_map('trim', explode(',', (string) ($training->emp_number ?? ''))), 'strlen'));
        $request->validate([
            'title' => 'required|string|max:255', 'in_out' => 'required|in:Inhouse,Outside',
            'type' => 'nullable|array', 'type.*' => 'distinct|in:Induction,On Job,Awareness,Certificate,License,Competitive',
            'provider' => 'required|string|max:255', 'agency' => 'required_if:in_out,Outside|nullable|string|max:255',
            'dur' => 'required|string|max:255', 'periods' => 'required|date_format:Y-m-d',
            'benefits' => 'nullable|string|max:2000',
            'number' => ($training ? 'nullable' : 'required').'|array|max:200',
            'number.*' => 'nullable|string|distinct',
        ]);
        $numbers = array_values(array_filter($request->input('number') ?? [], 'strlen'));
        if ((!$training || !$request->boolean('participant_selection')) && !$numbers) {
            if (!$training) throw ValidationException::withMessages(['number' => 'Select at least one employee.']);
            $numbers = $storedNumbers;
        }
        $employees = EmployeeDetails::whereIn('emp_number', $numbers)->get()->keyBy('emp_number');
        foreach ($numbers as $number) {
            if (!$employees->has($number) && !in_array($number, $storedNumbers, true)) {
                throw ValidationException::withMessages(['number' => 'Select employees from the directory.']);
            }
        }
        $fields = [
            'training_title' => $request->input('title'), 'inhouse_outside' => $request->input('in_out'),
            'training_type' => implode(',', $request->input('type') ?? []), 'training_provider' => $request->input('provider'),
            'training_agency' => $request->input('in_out') === 'Outside' ? $request->input('agency') : null,
            'training_duration' => $request->input('dur'), 'periods' => $request->input('periods'),
            'benefits' => $request->input('benefits') ?? '',
        ];
        // Replace participant snapshots only when the selected employee numbers change.
        if (!$training || $numbers !== $storedNumbers) {
            $fields['emp_number'] = implode(',', $numbers);
            foreach (['employee_id'=>'id','emp_name'=>'emp_name','position'=>'emp_position','emp_department'=>'emp_department'] as $field=>$property) {
                $original = explode(',', (string) ($training->{$field} ?? ''));
                $fields[$field] = implode(',', array_map(function ($number) use ($employees, $property, $original, $storedNumbers) {
                    $previousIndex = array_search($number, $storedNumbers, true);
                    return $employees->get($number)->{$property} ?? ($previousIndex === false ? '' : ($original[$previousIndex] ?? ''));
                }, $numbers));
            }
        }
        if ($training) {
            $fields['updated_at'] = now();
            DB::table('hr_training')->where('id', $training->id)->update($fields);
        } else {
            DB::table('hr_training')->insert($fields + [
                'posted_id' => $request->user()->employeeid, 'created_at' => now(),
            ]);
        }

        return redirect('/user/hrtmgmt')->with('msg', $training ? 'Training updated.' : 'Training scheduled.');
    }

    public function evaluate(Request $request)
    {
        return $this->page('evaluate', [
            'training' => $this->training($request),
            'questions' => DB::table('trainingdetails')->orderBy('id')->get(),
            'canManageQuestions' => $this->canManageQuestions(),
        ]);
    }

    public function evalqstns(Request $request)
    {
        $input = $request->validate([
            'id' => 'required|integer|exists:hr_training,id', 'qstn' => 'required|array',
            'qstn.*' => 'required|in:0,0.1,0.2,0.3',
        ]);

        DB::transaction(function () use ($input, $request) {
            $ids = DB::table('trainingdetails')->orderBy('id')->pluck('id')->map(function ($id) { return (int) $id; })->all();
            $answers = $input['qstn'];
            if (!$ids || array_diff($ids, array_keys($answers)) || array_diff(array_keys($answers), $ids)) {
                throw ValidationException::withMessages(['qstn' => 'Answer each current evaluation question before submitting.']);
            }
            $this->recordScore($input['id'], round(array_sum($answers) / (count($ids) * 0.3) * 100, 2), $request);
        });

        return redirect('/user/hrtmgmt')->with('msg', 'Training evaluation saved.');
    }

    public function updatestatus(Request $request)
    {
        abort_unless($this->canManage(), 403);
        return $this->page('updatestatus', ['training' => $this->training($request)]);
    }

    public function eval(Request $request)
    {
        abort_unless($this->canManage(), 403);
        $input = $request->validate([
            'id' => 'required|integer|exists:hr_training,id', 'status' => 'required|numeric|between:0,100',
        ]);
        $this->recordScore($input['id'], round((float) $input['status'], 2), $request);
        return redirect('/user/hrtmgmt')->with('msg', 'Training score updated.');
    }

    private function recordScore(int $id, float $score, Request $request): void
    {
        DB::table('hr_training')->where('id', $id)->update([
            'status' => $score, 'evaluatedby' => $request->user()->employeeid,
            'evaluated_at' => now()->format('d-m-Y h:i:s A'),
        ]);
    }

    public function addqstns()
    {
        abort_unless($this->canManageQuestions(), 403);
        return $this->page('addqstns', ['data' => DB::table('trainingdetails')->orderBy('id')->get()]);
    }

    public function insertqstns(Request $request)
    {
        abort_unless($this->canManageQuestions(), 403);
        $input = $request->validate(['qstn' => 'required|string|max:255']);
        DB::table('trainingdetails')->insert(['item' => $input['qstn']]);
        return back()->with('msg', 'Evaluation question added.');
    }

    public function CarryQstnID(Request $request)
    {
        abort_unless($this->canManageQuestions(), 403);
        $input = $request->validate(['val' => 'required|integer|exists:trainingdetails,id']);
        DB::table('trainingdetails')->where('id', $input['val'])->delete();
        return back()->with('msg', 'Evaluation question deleted.');
    }

    public function updateqstns(Request $request)
    {
        abort_unless($this->canManageQuestions(), 403);
        $input = $request->validate(['id' => 'required|integer|exists:trainingdetails,id', 'item' => 'required|string|max:255']);
        DB::table('trainingdetails')->where('id', $input['id'])->update(['item' => $input['item']]);
        return back()->with('msg', 'Evaluation question updated.');
    }

    public function deletejob(Request $request)
    {
        return $this->deleteRecord($request, 'hr_job', '/user/hrjmgmt', 'Job description');
    }

    public function deletetraining(Request $request)
    {
        return $this->deleteRecord($request, 'hr_training', '/user/hrtmgmt', 'Training session');
    }

    private function deleteRecord(Request $request, string $table, string $redirect, string $label)
    {
        abort_unless($this->canManage(), 403);
        $id = $request->validate(['val' => 'required|integer|min:1'])['val'];
        DB::transaction(function () use ($id, $table, $label, $request) {
            abort_unless(DB::table($table)->where('id', $id)->delete(), 404);
            $this->logActivity($request, $label.' deleted (record '.$id.').');
        });
        return redirect($redirect)->with('msg', $label.' deleted.');
    }

    public function editjob_mr(Request $request)
    {
        return $this->editDetails($request, 'hr_job', false);
    }

    public function edittraining_mr(Request $request)
    {
        abort_unless($this->canManage(), 403);
        return $this->editDetails($request, 'hr_training', true);
    }

    private function editDetails(Request $request, string $table, bool $training)
    {
        $raw = $request->validate(['val' => 'required|string|regex:/^\d+(,\d+)*$/|max:600'])['val'];
        $ids = array_unique(array_map('intval', explode(',', $raw)));
        $records = DB::table($table)->whereIn('id', $ids)->orderBy('id')->get();
        abort_unless($records->count() === count($ids), 404);
        foreach ($records as $record) {
            $record->edit_date = $this->dateInput($training ? $record->periods : $record->prepared_on);
        }
        return $this->page('edit-details', ['records' => $records, 'training' => $training]);
    }

    public function editmrjob(Request $request)
    {
        return $this->saveDetails($request, false);
    }

    public function editmrtraining(Request $request)
    {
        abort_unless($this->canManage(), 403);
        return $this->saveDetails($request, true);
    }

    private function saveDetails(Request $request, bool $training)
    {
        $table = $training ? 'hr_training' : 'hr_job';
        $fields = $training
            ? ['title'=>'training_title','name'=>'training_provider','dur'=>'training_duration','date'=>'periods','ben'=>'benefits']
            : ['pos'=>'position_title','title'=>'job_code','name'=>'reports_to','dur'=>'prepared_on'];
        $rules = ['sno'=>'required|array|max:100','sno.*'=>'required|integer|distinct|exists:'.$table.',id'];
        foreach ($fields as $input=>$column) {
            $rules[$input] = 'required|array';
            $rules[$input.'.*'] = in_array($column, ['prepared_on','periods'], true)
                ? 'required|date_format:Y-m-d' : ($column === 'benefits' ? 'nullable|string|max:2000' : 'required|string|max:255');
        }
        $data = $request->validate($rules);
        foreach ($fields as $input=>$column) {
            if (array_keys($data[$input]) !== array_keys($data['sno'])) {
                throw ValidationException::withMessages([$input => 'Submit the details for each selected record.']);
            }
        }
        DB::transaction(function () use ($data, $fields, $table, $request, $training) {
            DB::table($table)->whereIn('id', $data['sno'])->orderBy('id')->lockForUpdate()->get(['id']);
            foreach ($data['sno'] as $index=>$id) {
                $values = ['updated_at'=>now()];
                foreach ($fields as $input=>$column) {
                    $values[$column] = $data[$input][$index] ?? '';
                }
                if (!$training && DB::table($table)->where('job_code', $values['job_code'])->where('id', '!=', $id)->exists()) {
                    throw ValidationException::withMessages(['title.'.$index => 'Enter a unique job code.']);
                }
                DB::table($table)->where('id', $id)->update($values);
                $this->logActivity($request, ($training ? 'Training session' : 'Job description').' updated (record '.$id.').');
            }
        });

        return redirect($training ? '/user/hrtmgmt' : '/user/hrjmgmt')->with('msg', 'Changes saved.');
    }

    private function logActivity(Request $request, string $message): void
    {
        DB::table('viewactivity')->insert([
            'name' => $request->user()->name, 'email' => $request->user()->email,
            'date' => today()->toDateString(), 'time' => now()->format('H:i:s'),
            'activity' => $message, 'type' => auth('admin')->check() ? 'admin' : 'user',
        ]);
    }

    private function canManage(): bool
    {
        return auth('admin')->check() || DB::table('representatives')->where('email', auth()->user()->email)->exists();
    }

    private function canManageQuestions(): bool
    {
        return auth('admin')->check() || DB::table('trainingcoordinators')->where('email', auth()->user()->email)->exists();
    }

    private function training(Request $request): Hrtraining
    {
        $id = filter_var($request->query('val'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        abort_unless($id, 404);
        return Hrtraining::findOrFail($id);
    }

    private function employees()
    {
        $departments = DB::table('departments')->pluck('departmentname', 'id');
        return EmployeeDetails::orderBy('emp_name')->orderBy('id')->get()->each(function ($employee) use ($departments) {
            $department = $employee->emp_department;
            $employee->department_label = is_numeric($department) ? $departments->get($department) : $department;
        });
    }

    private function trainingState($score, string $date): string
    {
        if (is_numeric($score)) return 'Evaluated';
        if ($date === '') return 'Date missing';
        return $date > today()->toDateString() ? 'Scheduled' : 'Awaiting evaluation';
    }

    private function dateInput($value): string
    {
        $display = \App\Helpers\SafetyDisplay::date($value);
        return $display === '—' ? '' : Carbon::createFromFormat('!d M Y', $display)->toDateString();
    }

    private function page(string $view, array $data = [])
    {
        return view('user.hr.'.$view, $data + ['model'=>DB::table('modenadisable')->first()]);
    }
}
