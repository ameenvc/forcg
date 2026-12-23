<?php

namespace App\Http\Controllers;

use App\Calibration_instrument;
use App\EmergencyResponseDetails;
use App\IncidentReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class OperationalRecordsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    private function access(string $module): void
    {
        $flags = ['incident' => 'incidentreport', 'emergency' => 'emergencyresponse', 'calibration' => 'calibration'];
        abort_unless(isset($flags[$module]), 404);
        abort_unless(
            (int) DB::table('modenadisable')->value($flags[$module]) === 1 &&
            (auth('admin')->check() || Gate::any([$module.'-all-pages', 'enable-all'])),
            403
        );
    }

    public function instrumentPhoto(int $id)
    {
        $this->access('calibration');
        $path = (string) Calibration_instrument::findOrFail($id)->instrument_image_path;
        abort_unless(preg_match('~^calibration/instruments/[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp)$~D', $path), 404);
        $filename = basename($path);
        $directories = [
            Storage::disk('local')->path('calibration/instruments'),
            Storage::disk('public')->path('calibration/instruments'),
            public_path('storage/calibration/instruments'),
        ];

        foreach ($directories as $directory) {
            $root = realpath($directory);
            $file = $root ? realpath($root.DIRECTORY_SEPARATOR.$filename) : false;
            if (!$file || strpos($file, $root.DIRECTORY_SEPARATOR) !== 0 || !is_file($file) || !is_readable($file)) {
                continue;
            }
            $info = @getimagesize($file);
            if ($info && in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return response()->file($file, [
                    'Content-Type' => $info['mime'],
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }

    public function analysis(string $module)
    {
        $this->access($module);
        abort_unless(in_array($module, ['incident', 'emergency'], true), 404);
        $analysis = app(\App\Services\OperationalAnalysis::class);
        $incidentOverview = null;
        if ($module === 'incident') {
            $year = request()->validate(['opened_year' => 'nullable|integer|between:1900,9998'])['opened_year'] ?? null;
            [$metrics, $sections, $incidentOverview] = $analysis->incident($year ? (int) $year : null);
        } else {
            [$metrics, $sections] = $analysis->emergency();
        }
        $title = $module === 'incident' ? 'Incident Overview' : ucfirst($module).' analysis';
        $registerUrl = route($module === 'incident' ? 'incidentregister' : 'emergency.register');

        return view('user.record-workflow.operational-analysis', compact('module', 'title', 'sections', 'metrics', 'registerUrl', 'incidentOverview') + [
            'model' => DB::table('modenadisable')->first(),
        ]);
    }

    public function detail(string $module, int $id)
    {
        $this->access($module);
        $links = [];
        if ($module === 'incident') {
            $record = IncidentReport::with(['departmentOfIncident', 'investigator.user', 'correctives'])->findOrFail($id);
            $title = $record->title ?? \App\Services\IncidentTitles::fromReport($record);
            $facts = [
                'Record ID' => sprintf('INC-%06d', $record->id),
                'Report number' => $record->report_no,
                'Incident type' => $record->incident_type,
                'Department' => optional($record->departmentOfIncident)->departmentname,
                'Investigation lead' => optional(optional($record->investigator)->user)->name,
                'Incident date' => $record->incidentdate,
                'Incident location' => $record->incidentplace,
                'Description' => $record->incidentdesc,
                'Immediate actions' => $record->actions,
                'Root cause' => $record->rootcause,
                'Investigation recommendations' => $record->corrective_act,
            ];
            $registerUrl = $record->reviewed === 'Closed' ? url('/user/incidents/closed/incidents') : route('incidentregister');
        } elseif ($module === 'emergency') {
            $record = EmergencyResponseDetails::with(['departmentdetails', 'locationdetails'])->findOrFail($id);
            $title = $record->emergency_situation_name;
            $facts = [
                'Record ID' => sprintf('EMR-%06d', $record->id),
                'Description' => $record->emergency_situation_desp,
                'Department' => optional($record->departmentdetails)->departmentname,
                'Location' => optional($record->locationdetails)->name,
                'Drill frequency' => $record->frequency,
                'Last drill' => $record->drill_date_last,
                'Next drill' => $record->drill_date_next,
                'Status' => EmergencyResponseDetails::scheduleStatus($record->duedate),
            ];
            $registerUrl = route('emergency.register');
            $links['Drill reports'] = route('emergency.viewdrillreport', $id);
            $links['Create drill report'] = route('emergency.createdrillreport', ['id' => $id, 'serialnum' => 1]);
        } else {
            $record = Calibration_instrument::with('departmentdetails')->findOrFail($id);
            $today = today();
            app(\App\Services\CalibrationStatus::class)->present($record, $today);
            $isReviewer = DB::table('calibrationreviewers')->where('email', auth()->user()->email)->exists();
            $workflowActions = app(\App\Services\RegisterWorkflowActions::class)->calibration(
                $record, $isReviewer, Gate::allows('edit-calibration'), $today->toDateString()
            );
            $links = array_column($workflowActions, 'href', 'label');
            $title = $record->Instrument_no;
            $calibrationHistory = app(\App\Services\CalibrationRecordHistory::class)->forInstrument($id);
            $rules = \App\Helpers\Calibration\CalibrationFormConfigurationHelper::fieldsForRecord($record->calibration_field_rules);
            $facts = [
                'Department' => $record->departmentLabel(),
                'Type' => $record->Type,
                'Status' => $record->Status,
                'Calibration frequency' => $record->Frequency,
                'Calibration date' => \App\Helpers\Calibration\CalibrationDate::display($record->dateofcal),
                'Least count' => $record->least_count,
                'Standard edition' => $record->standard_edition,
                'Acceptance criteria' => $record->acceptance_criteria,
                'Next calibration due' => \App\Helpers\Calibration\CalibrationDate::display($record->Duedate),
                'First use date' => \App\Helpers\Calibration\CalibrationDate::display($record->date_of_first_use),
            ];
            foreach (['Instrument_desc' => 'Description', 'Holder' => 'Custodian or location', 'Capacity' => 'Measuring range', 'Instru_Manufacturer' => 'Instrument manufacturer', 'Agency' => 'Calibration provider', 'Calib_procedure' => 'Calibration procedure'] as $field => $label) {
                if ($rules[$field]['enable_field'] ?? true) {
                    $facts[$rules[$field]['field_display_label'] ?? $label] = $record->{$field};
                }
            }
            $external = strtolower((string) $record->Type) === 'external';
            $registerUrl = url('/user/calibrationmgmt?tab='.($external ? 'ext' : 'int').'&rowId='.$id);
            $links['Calibration log'] = url('/user/calibration/'.($external ? 'cal_logext' : 'cal_log').'?val='.$id);
        }

        return view('user.record-workflow.operational-detail', compact('module', 'title', 'facts', 'registerUrl', 'links') + [
            'incident' => $module === 'incident' ? $record : null,
            'instrument' => $module === 'calibration' ? $record : null,
            'calibrationHistory' => $calibrationHistory ?? null,
            'model' => DB::table('modenadisable')->first(),
        ]);
    }
}
