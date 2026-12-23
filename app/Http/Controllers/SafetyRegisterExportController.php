<?php

namespace App\Http\Controllers;

use App\HseIssue;
use App\Nearmiss;
use App\Services\DocumentExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SafetyRegisterExportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa', 'throttle:12,1']);
    }

    public function download(Request $request, string $format, string $module)
    {
        $raw = $request->validate(['ids' => 'required|string|max:65000']);
        $ids = json_decode($raw['ids'], true);
        $request->merge(['record_ids' => $ids]);
        $input = $request->validate([
            'record_ids' => 'required|array|min:1|max:3000',
            'record_ids.*' => 'required|integer|min:1|distinct',
            'scope' => 'required|in:index,openissue,closedissue',
        ]);

        $isObservation = $module === 'hseobservation';
        $individual = $isObservation && count($input['record_ids']) === 1 && $request->boolean('record_detail');
        $query = $isObservation
            ? HseIssue::with(['departmentHse', 'hseCategory', 'responsible', 'postedBy', 'approvedByHse', 'closedByHse'])
                ->where('category', '!=', 'Near Miss')
            : Nearmiss::with(['responsible', 'postedByUser', 'approvedByUser', 'closedByUser']);

        $query->whereIn('status', $input['scope'] === 'closedissue'
            ? ['closed', 'closed after due']
            : ['open']);
        if ($input['scope'] === 'openissue') {
            $query->where('responsibility', $request->user()->email);
        }

        $records = $query->whereIn('id', $input['record_ids'])->get()->keyBy('id');
        abort_if($records->isEmpty(), 404, 'No matching records are available for export.');
        abort_unless($records->count() === count($input['record_ids']), 422, 'The register changed. Refresh it and export again.');

        $ratings = $isObservation ? DB::table('hsetypes')->pluck('hsetype', 'id') : collect();
        $reportEvidence = $isObservation ? $this->evidence('multiplehseissues', 'issue_file', $input['record_ids']) : collect();
        $actionEvidence = $isObservation ? $this->evidence('multiplehseactions', 'action_file', $input['record_ids']) : collect();
        $summary = [];
        $full = [];
        $details = [];

        foreach ($input['record_ids'] as $id) {
            $record = $records->get($id);
            $reference = $record->register_reference;
            $summaryRow = [
                $reference,
                $record->title,
                $isObservation ? ($record->departmentHse->departmentname ?? $record->department) : $record->department,
                $isObservation ? $ratings->get($record->type, $record->type) : $record->type,
                $record->responsible->name ?? $record->responsibility,
                $this->date($isObservation ? $record->duedate : $record->targetdate),
                \App\Helpers\SafetyDisplay::stage($record->processstage),
                $record->impl_status,
            ];
            $summary[] = $summaryRow;
            $fields = [
                'Legacy reference' => $record->issueid,
                'Category' => $isObservation ? $record->categoryName : null,
                'Area' => $record->area,
                'Status' => $record->status,
                'Reported' => $this->date($isObservation ? $record->postdate : $record->getRawOriginal('created_at')),
                'Observation' => $record->observation,
                'Recommended action' => $record->agreedaction,
                'Correction' => $record->correction,
                'Root cause' => $record->rootcause,
                'Corrective action' => $record->correctiveaction,
                'Remarks' => $record->remarks,
                'Action review remarks' => $record->action_remarks,
                'Report evidence' => $isObservation ? $reportEvidence->get($id) : $record->file,
                'Action evidence' => $isObservation ? $actionEvidence->get($id) : $record->action_file,
                'Reported by' => $isObservation ? ($record->postedBy->name ?? $record->postedby)
                    : ($record->reporter_name ?: ($record->reportedName ?: ($record->postedByUser->name ?? $record->postedby))),
                'Reporter ID' => $isObservation ? null : $record->reportedId,
                'Last reviewed' => $this->date($record->last_reviewed_at),
                'Approved by' => $isObservation ? ($record->approvedByHse->name ?? $record->approvedby) : ($record->approvedByUser->name ?? $record->approvedby),
                'Closed by' => $isObservation ? ($record->closedByHse->name ?? $record->closedby) : ($record->closedByUser->name ?? $record->closedby),
            ];
            $full[] = array_merge($summaryRow, array_values($fields));
            if ($individual || ($format === 'word' && !$isObservation)) {
                foreach ($fields as $label => $value) {
                    if ($value !== null && $value !== '') $details[] = [$reference, $label, $value];
                }
            }
        }

        $headings = ['Record ID', 'Title', 'Department', 'Rating', 'Responsible person', 'Due date', 'Process stage', 'Action status'];
        $moduleName = $isObservation ? 'HSE Observation' : 'Near Miss';
        $viewName = ['index' => 'Register', 'openissue' => 'My open records', 'closedissue' => 'Closed records'][$input['scope']];
        $title = $moduleName . ' — ' . ($individual ? $records->first()->register_reference : $viewName);
        if ($format === 'excel') {
            array_unshift($full, array_merge($headings, array_keys($fields)));
            $rows = array_map(function (array $row) {
                return array_map(function ($value) { return mb_substr((string) $value, 0, 32000); }, $row);
            }, $full);
            return app(BrandedExportController::class)->spreadsheet(Request::create('/', 'POST', [
                'title' => $title,
                'format' => 'excel',
                'rows' => $rows,
            ]));
        }

        $sections = [['title' => 'Matching records', 'headings' => $headings, 'rows' => $summary]];
        if ($details) $sections[] = ['title' => 'Record details', 'headings' => ['Record ID', 'Field', 'Value'], 'rows' => $details];
        return app(DocumentExport::class)->download([
            'title' => $title,
            'subtitle' => number_format($records->count()) . ' matching records',
            'landscape' => true,
            'sections' => $sections,
        ], $format);
    }

    private function evidence(string $table, string $column, array $ids)
    {
        return DB::table($table)->whereIn('id', $ids)->get(['id', $column])->groupBy('id')
            ->map(function ($files) use ($column) { return $files->pluck($column)->unique()->implode(', '); });
    }

    private function date($value): string
    {
        $timestamp = $value ? strtotime((string) $value) : false;
        return $timestamp === false ? '' : date('d M Y', $timestamp);
    }
}
