<?php

namespace App\Services;

use App\Changecategory;
use App\ContextCrs;
use App\Departments;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

class ContextReport
{
    private $register;
    private $categories;
    private $departments;

    public function __construct(ContextRegister $register)
    {
        $this->register = $register;
    }

    public function find(string $kind, int $id)
    {
        switch ($kind) {
            case 'issues':
                $record = DB::table('context_issues')->find($id);
                break;
            case 'parties':
                $record = DB::table('context_parties')->where('Cid', $id)->first();
                break;
            case 'changes':
                $record = ContextCrs::with(ContextRegister::RELATIONS)->find($id);
                break;
            default:
                abort(404);
        }

        abort_unless($record, 404);

        return $record;
    }

    public function present(string $kind, $record): array
    {
        $groups = [];
        $links = [];
        $attachment = null;
        $requirements = collect();
        $requirementAnchors = [];
        if ($kind === 'issues') {
            $groups['Overview'] = [
                'Type' => $record->type, 'Issue' => $record->issue, 'Purpose' => $record->purpose,
                'Bias' => $record->bias, 'Significance' => $record->significance, 'Status' => $record->status,
            ];
            [$linkedItems, $links] = app(ContextIssueLinks::class)->report($record->id);
            if ($linkedItems) {
                $groups['Linked Items'] = $linkedItems;
            }
            $groups['Monitoring and ownership'] = [
                'Monitoring methodology' => $record->monitoring, 'Accountability' => $record->accountability,
                'Posted by' => $this->postedBy($record->posted_by),
            ];
            if (property_exists($record, 'next_review_on')) {
                $groups['Monitoring and ownership']['Next review date'] = $this->register->date($record->next_review_on);
                $reviews = app(ContextReview::class)->history('issues', [$record->id])->get($record->id, collect());
                $this->appendReviews($groups, $reviews);
            }
            $groups['History'] = [
                'Added' => $this->register->date($record->created_at),
                'Last updated' => $this->register->date($record->updated_at),
            ];
        } elseif ($kind === 'parties') {
            $groups['Overview'] = [
                'Party type' => $record->type, 'Purpose' => $record->purpose, 'Status' => $record->status,
                'Posted by' => $this->postedBy($record->posted_by),
                'Added' => $this->register->date($record->created_at),
                'Last updated' => $this->register->date($record->updated_at),
            ];
            $requirements = DB::table('context_partiesreqs')->where('Cid', $record->Cid)->orderBy('id')->get();
            $reviewHistory = app(ContextReview::class)->history('requirements', $requirements->pluck('id')->all());
            foreach ($requirements as $requirement) {
                $heading = 'Requirement '.$this->register->reference($kind, $record).'/'.($requirement->reqid ?: $requirement->id);
                if (isset($groups[$heading])) {
                    $heading .= ' (record '.$requirement->id.')';
                }
                $requirementAnchors[$heading] = 'requirement-'.$requirement->id;
                $groups[$heading] = [
                    'Requirement' => $requirement->reqip, 'Monitoring methodology' => $requirement->monitoring,
                    'Accountability' => $requirement->accountability,
                    'Added' => $this->register->date($requirement->created_at),
                    'Reviewed' => $this->register->date($requirement->reviewed_at),
                ];
                if (property_exists($requirement, 'next_review_on')) {
                    $groups[$heading] += [
                        'Source or reference' => $requirement->source_reference,
                        'Applicability' => $requirement->applicability,
                        'Applicability rationale' => $requirement->applicability_reason,
                        'Next review date' => $this->register->date($requirement->next_review_on),
                    ];
                    $this->appendReviews($groups, $reviewHistory->get($requirement->id, collect()), $heading);
                }
            }
        } else {
            $this->categories = $this->categories ?? Changecategory::pluck('category', 'id');
            $this->departments = $this->departments ?? Departments::pluck('departmentname', 'id');
            $record->loadMissing('correctiveDetails');
            $groups['Overview'] = [
                'Change category' => $this->register->category($record->category, $this->categories),
                'Department' => $record->departmentDetails->departmentname ?? $record->department,
                'Status' => $record->status, 'Action progress' => $record->action_status,
                'Priority' => $record->priorityDetails->name ?? $record->priority,
                'Severity' => $record->severity->name ?? null,
                'Scope' => $record->scope, 'Reason' => $record->reason, 'Benefits' => $record->benefits,
                'Impacts' => $record->impacts, 'Risk identified' => $record->risk_identified,
                'Changing product or service' => $record->changing_product, 'Actions' => $record->actions,
            ];
            $groups['People'] = [
                'Initiator' => $record->initiatorBy->name ?? $record->initiator,
                'Posted by' => $record->postedByDetails->name ?? $record->postedby,
                'Review authority' => $record->reviewer->name ?? $record->rev_authority,
                'Approval authority' => $record->approver->name ?? $record->appr_authority,
            ];
            $groups['History'] = [
                'Added' => $this->register->date($record->getRawOriginal('created_at')),
                'Last updated' => $this->register->date($record->getRawOriginal('updated_at')),
                'Last reviewed' => $this->register->date($record->reviewed_at),
                'Reviewed by' => $record->reviewedBy->name ?? $record->reviewed_by,
                'Review remarks' => $record->remarks, 'Review proposal' => $record->proposal,
                'Approved by' => $record->approvedBy->name ?? $record->approved_by,
                'Approval remarks' => $record->higherremarks, 'Approval proposal' => $record->higherproposal,
                'Closed by' => $record->closedBy->name ?? $record->closed_by,
                'Closure or follow-up notes' => $record->description,
            ];
            if (Schema::hasTable('module_workflow_events')) {
                $events = DB::table('module_workflow_events')->where('module', 'context')
                    ->where('record_id', $record->id)->orderBy('id')->get();
                if ($events->isNotEmpty()) {
                    $groups['Workflow history'] = [];
                    foreach ($events as $event) {
                        $change = json_decode($event->changes, true);
                        $progress = $change['action_status']['after'] ?? null;
                        $groups['Workflow history'][$this->register->date($event->created_at).' · '.$event->id] =
                            $event->action.($progress ? ' · '.$progress : '');
                    }
                }
            }
            $ohs = DB::table('ohs')->join('ohsrisk', 'ohs.id', '=', 'ohsrisk.ohs_id')
                ->where('ohs.context_id', $record->id)->get(['ohs.actid', 'ohsrisk.riskid']);
            $environment = DB::table('environment')->join('enviaspects', 'environment.Eid', '=', 'enviaspects.Eid')
                ->where('environment.context_id', $record->id)->get(['environment.department', 'environment.count', 'enviaspects.aspect_id']);
            $groups['Linked records'] = [
                'Health and safety risks' => $ohs->map(function ($risk) {
                    return $risk->actid.'/'.$risk->riskid;
                })->implode(', '),
                'Environmental aspects' => $environment->map(function ($aspect) {
                    $department = $this->departments[$aspect->department] ?? $aspect->department;
                    return strtoupper(substr((string) $department, 0, 3)).$aspect->count.'/'.$aspect->aspect_id;
                })->implode(', '),
                'Corrective action' => $record->correctiveDetails->issueid ?? null,
            ];
            if ($record->correctiveDetails && (app(ModuleWorkflowAccess::class)->permission('corrective-all-pages') || app(ModuleWorkflowAccess::class)->permission('enable-all'))) {
                $links['Corrective action'] = route('corrective.detail', $record->correctiveDetails->id);
            }
            $attachment = $this->attachmentName($record->file);
            $groups['Attachments'] = ['Supporting attachment' => $attachment];
        }

        return [
            'reference' => $this->register->reference($kind, $record),
            'title' => $this->register->title($kind, $record),
            'groups' => $groups,
            'links' => $links,
            'requirements' => $requirements,
            'requirementAnchors' => $requirementAnchors,
            'attachment' => $attachment,
        ];
    }

    private function appendReviews(array &$groups, $reviews, string $prefix = ''): void
    {
        foreach ($reviews as $review) {
            $heading = trim($prefix.' Review '.$review->id);
            $groups[$heading] = [
                'Outcome' => $review->outcome,
                'Reviewed by' => $review->reviewer,
                'Reviewed' => $this->register->date($review->reviewed_at),
                'Evidence and follow-up' => $review->note,
                'Next review date' => $this->register->date($review->next_review_on),
            ];
        }
    }

    private function postedBy($value)
    {
        return $value ? (User::where('employeeid', $value)->value('name') ?? $value) : null;
    }

    public function attachmentName($name): ?string
    {
        if (!$name) {
            return null;
        }

        return preg_replace('/^[a-f0-9]{32}--/', '', basename($name));
    }

    public function attachmentPath($name): ?string
    {
        if (!$name || basename($name) !== $name || in_array($name, ['.', '..'], true)) {
            return null;
        }
        foreach ([Storage::disk('local')->path('context-files'), public_path('storage/context_files')] as $directory) {
            $base = realpath($directory);
            $path = realpath($directory.DIRECTORY_SEPARATOR.$name);
            if ($base && $path && strpos($path, $base.DIRECTORY_SEPARATOR) === 0 && is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    public function export(string $kind, string $format, $records)
    {
        $reports = $records->map(function ($record) use ($kind) {
            return $this->present($kind, $record);
        });
        $registerTitle = ContextRegister::PAGES[$kind][0];
        $module = ContextRegister::moduleName($kind);
        $title = $module === $registerTitle ? $registerTitle : $module.' — '.$registerTitle;
        $brand = app(ExportBranding::class)->resolve();
        $filename = $kind === 'changes' ? 'change-log-register' : 'enterprise-profile-and-scope-'.$kind;
        if ($format === 'print') {
            return view('user.context.report', compact('title', 'brand', 'reports'));
        }
        if ($format === 'pdf') {
            return app('dompdf.wrapper')->loadView('user.context.report', compact('title', 'brand', 'reports'))
                ->setPaper('a4')->download($filename.'.pdf');
        }
        if ($format === 'word') {
            return $this->word($filename, $title, $brand, $reports);
        }

        return $this->excel($filename, $title, $registerTitle, $brand, $reports);
    }

    private function word(string $filename, string $title, array $brand, $reports)
    {
        return response()->streamDownload(function () use ($title, $brand, $reports) {
            Settings::setOutputEscapingEnabled(true);
            $word = new PhpWord();
            $word->setDefaultFontName('Calibri');
            $word->setDefaultFontSize(10);
            $word->addTitleStyle(1, ['size' => 17, 'bold' => true]);
            $word->addTitleStyle(2, ['size' => 13, 'bold' => true]);
            $word->addTitleStyle(3, ['size' => 11, 'bold' => true]);
            $section = $word->addSection(['marginLeft' => 850, 'marginRight' => 850]);
            $header = $section->addHeader();
            if ($brand['path']) {
                $width = min(100, 36 * $brand['width'] / $brand['height']);
                $header->addImage($brand['path'], ['width' => $width, 'height' => $width * $brand['height'] / $brand['width']]);
            }
            if ($brand['name']) {
                $header->addText($brand['name'], ['bold' => true]);
            }
            $section->addTitle($title, 1);
            if ($reports->isEmpty()) {
                $section->addText('No records match this view.');
            }
            foreach ($reports as $report) {
                $section->addTitle($report['reference'].' · '.$report['title'], 2);
                foreach ($report['groups'] as $group => $fields) {
                    $section->addTitle((string) $group, 3);
                    $table = $section->addTable(['borderSize' => 4, 'borderColor' => 'DEE4EF', 'cellMargin' => 90]);
                    foreach ($fields as $label => $value) {
                        $table->addRow();
                        $table->addCell(2400)->addText($label, ['bold' => true]);
                        $cell = $table->addCell(6900);
                        foreach (preg_split('/\R/u', $this->display($value)) as $line) {
                            $cell->addText($line);
                        }
                    }
                }
            }
            IOFactory::createWriter($word, 'Word2007')->save('php://output');
        }, $filename.'.docx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }

    private function excel(string $filename, string $title, string $registerTitle, array $brand, $reports)
    {
        return response()->streamDownload(function () use ($title, $registerTitle, $brand, $reports) {
            $book = new Spreadsheet();
            $sheet = $book->getActiveSheet()->setTitle($registerTitle);
            $heading = 1;
            if ($brand['path']) {
                $drawing = new Drawing();
                $drawing->setPath($brand['path'])->setHeight(36)->setCoordinates('A1')->setWorksheet($sheet);
                $sheet->getRowDimension(1)->setRowHeight(32);
                $heading++;
            }
            $sheet->setCellValueExplicit('A'.$heading++, $brand['name'], DataType::TYPE_STRING);
            $sheet->mergeCells('A'.$heading.':E'.$heading);
            $sheet->setCellValueExplicit('A'.$heading++, $title, DataType::TYPE_STRING);
            $sheet->fromArray(['Record ID', 'Title', 'Section', 'Field', 'Value'], null, 'A'.$heading);
            $sheet->freezePane('C'.($heading + 1));
            $sheet->getStyle('A1:E'.$heading)->getFont()->setBold(true);
            $sheet->getStyle('A'.$heading.':E'.$heading)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE7EEF9');
            $row = $heading + 1;
            foreach ($reports as $report) {
                foreach ($report['groups'] as $group => $fields) {
                    foreach ($fields as $label => $value) {
                        foreach (array_combine(range('A', 'E'), [$report['reference'], $report['title'], $group, $label, $this->display($value)]) as $column => $text) {
                            $sheet->setCellValueExplicit($column.$row, $text, DataType::TYPE_STRING);
                        }
                        $row++;
                    }
                }
            }
            $sheet->setAutoFilter('A'.$heading.':E'.max($heading + 1, $row - 1));
            $sheet->getStyle('A1:E'.max($heading, $row - 1))->getAlignment()->setWrapText(true)->setVertical('top');
            foreach (['A' => 25, 'B' => 36, 'C' => 24, 'D' => 28, 'E' => 72] as $column => $width) {
                $sheet->getColumnDimension($column)->setWidth($width);
            }
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function reportSegments($value): array
    {
        $lines = preg_split('/\R/u', $this->display($value));
        $segments = [];
        $segment = [];
        $length = 0;
        foreach ($lines as $line) {
            foreach ($line === '' ? [''] : mb_str_split($line, 700) as $part) {
                $size = mb_strlen($part);
                if ($segment && ($length + $size > 700 || count($segment) >= 12)) {
                    $segments[] = implode("\n", $segment);
                    $segment = [];
                    $length = 0;
                }
                $segment[] = $part;
                $length += $size;
            }
        }
        if ($segment) {
            $segments[] = implode("\n", $segment);
        }

        return $segments;
    }

    public function display($value): string
    {
        return trim((string) $value) === '' ? '—' : (string) $value;
    }
}
