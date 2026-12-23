<?php

namespace App\Services;

use App\Calibration_instrument;
use App\Corrective;
use App\EmergencyDrillReportDetail;
use App\EmergencyResponseDetails;
use App\Helpers\IncidentStageLabel;
use App\IncidentReport;
use Carbon\Carbon;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class OperationalAnalysis
{
    public function incident(?int $openedYear = null): array
    {
        $query = IncidentReport::with('departmentOfIncident');
        if (Schema::hasColumn('incident_reports', 'archived_at')) {
            $query->whereNull('archived_at');
        }
        $all = $query->get();
        $creationYear = function ($record) {
            $date = $this->date($record->getRawOriginal('created_at')) ?? $this->date($record->addeddate);
            return $date ? (int) $date->format('Y') : null;
        };
        $years = $all->map($creationYear)->filter()->unique()->values()->all();
        $records = $openedYear ? $all->filter(fn ($record) => $creationYear($record) === $openedYear) : $all;
        $actions = $records->isEmpty() ? collect() : Corrective::whereIntegerInRaw('incident_id', $records->modelKeys())->get();
        $actions = $actions->reject(fn ($action) => strtolower(trim((string) $action->status)) === 'removed');
        $byIncident = $actions->countBy('incident_id');
        $activeActions = $actions->reject(fn ($action) => in_array(strtolower(trim((string) $action->status)), ['closed', 'closed after due'], true));
        $metrics = ['Incidents' => $records->count(), 'Incidents closed' => $records->where('reviewed', 'Closed')->count(),
            'Corrective actions' => $actions->count(), 'Actions active' => $activeActions->count()];
        $overview = $this->incidentWorkload($records, $activeActions, $years, $openedYear);

        return [$metrics, [
            'Incident activity' => [
                $this->incidentTrend($records->pluck('incidentdate'), $openedYear),
                $this->chart('Incidents by type', $records->flatMap(function ($record) {
                    $types = collect(explode(',', (string) $record->incident_type))->map([$this, 'label'])
                        ->reject(fn ($type) => $type === 'Unspecified')->unique()->values();
                    return $types->isEmpty() ? ['Unspecified'] : $types;
                })->countBy()->sortDesc(), 'ranked', 'An incident can have several types.'),
                $this->chart('Incidents by department', $records->countBy(function ($record) {
                    $name = optional($record->departmentOfIncident)->departmentname;
                    $legacy = $this->label($record->department);
                    return $name ?: (is_numeric($legacy) || $legacy === 'Unspecified' ? 'Unassigned or other' : $legacy);
                })->sortDesc(), 'ranked'),
                $this->chart('Incidents by weekday', $records->map(function ($record) {
                    return optional($this->date($record->incidentdate))->format('l');
                })->filter()->countBy()->sortDesc(), 'weekday-pareto'),
            ],
            'Investigation and follow-up' => [
                $this->chart('Incident stage', $records->countBy(function ($record) {
                    return $this->label(IncidentStageLabel::forRecord($record)[0]);
                })->sortDesc(), 'stage-distribution'),
                $this->chart('Investigation status', $this->counts($records, 'investigation_status')->sortDesc(), 'investigation-follow-up'),
                $this->chart('Overdue corrective action aging', collect($overview['aging']), 'bar',
                    'Days past the recorded correction target date for active linked actions.'),
                $this->chart('Actions per incident', $records->countBy(function ($record) use ($byIncident) {
                    $count = $byIncident->get($record->id, 0);
                    return $count >= 4 ? '4+' : $count;
                })->sortKeys(), 'bar'),
            ],
        ], $overview];
    }

    private function incidentWorkload(Collection $records, Collection $actions, array $years, ?int $year): array
    {
        $today = Carbon::today('Asia/Riyadh');
        $asOf = $today->toDateString();
        $groups = array_fill_keys(['Overdue corrective actions', 'Investigations in progress', 'Awaiting incident review', 'Active corrective actions without a deadline'], []);
        $open = $records->reject(fn ($record) => in_array($record->reviewed, ['Closed', 'Withdrawn'], true));
        $headlineRecords = ['Open incidents' => [], 'Active corrective actions' => []];
        $closed = $records->where('reviewed', 'Closed');
        $closedRecords = $closed->map(fn ($record) => [
            'reference' => sprintf('INC-%06d', $record->id),
            'title' => IncidentTitles::forActionRegister($record),
            'url' => route('operational.detail', ['module' => 'incident', 'id' => $record->id]),
        ])->values()->all();
        foreach ($open as $record) {
            $row = [
                'reference' => sprintf('INC-%06d', $record->id), 'title' => IncidentTitles::forActionRegister($record),
                'url' => route('operational.detail', ['module' => 'incident', 'id' => $record->id]),
            ];
            $headlineRecords['Open incidents'][] = $row;
            if (in_array($record->reviewed, ['Under review', 'Under Secondary Review'], true)) {
                $groups['Awaiting incident review'][] = $row;
            }
            if ($record->investigation_status === 'Under Investigation') $groups['Investigations in progress'][] = $row;
        }
        $groups['Active corrective actions without an owner'] = [];
        $aging = array_fill_keys(['1–30 days', '31–60 days', '61–90 days', '91+ days'], 0);
        foreach ($actions as $action) {
            $date = $this->date($action->correction_target_date);
            $due = $date ? $date->format('Y-m-d') : null;
            $row = ['reference' => $action->issueid, 'title' => $action->title, 'due' => $due,
                'url' => route('corrective.detail', $action->id)];
            $headlineRecords['Active corrective actions'][] = $row;
            $owners = array_filter(array_map('trim', explode(',', (string) $action->correction_responsibility)),
                fn ($owner) => !in_array(strtolower($owner), ['', 'null', '-'], true));
            if (!$owners) $groups['Active corrective actions without an owner'][] = $row;
            if ($due && $due >= $asOf) continue;
            if ($due) {
                $days = (int) abs(Carbon::parse($due, 'Asia/Riyadh')->diffInDays($today));
                $bucket = $days <= 30 ? '1–30 days' : ($days <= 60 ? '31–60 days' : ($days <= 90 ? '61–90 days' : '91+ days'));
                $aging[$bucket] = $aging[$bucket] + 1;
            }
            $groups[$due ? 'Overdue corrective actions' : 'Active corrective actions without a deadline'][] = $row;
        }
        usort($groups['Overdue corrective actions'], fn ($a, $b) => strcmp($a['due'], $b['due']));
        $investigationRecords = $records->groupBy(fn ($record) => $this->label($record->investigation_status))
            ->map(fn ($group) => $group->map(fn ($record) => [
                'reference' => sprintf('INC-%06d', $record->id),
                'title' => IncidentTitles::forActionRegister($record),
                'url' => route('operational.detail', ['module' => 'incident', 'id' => $record->id]),
            ]));
        return [
            'investigationRecords' => $investigationRecords, 'headlineRecords' => $headlineRecords,
            'year' => $year, 'years' => $years, 'asOf' => $today->format('d M Y'), 'groups' => $groups, 'aging' => $aging,
            'counts' => ['Open incidents' => $open->count(), 'Investigations in progress' => count($groups['Investigations in progress']),
                'Active corrective actions' => $actions->count(), 'Overdue corrective actions' => count($groups['Overdue corrective actions'])],
            'closedRecords' => $closedRecords, 'closureTotal' => $closed->count() + $open->count(),
        ];
    }

    public function emergency(): array
    {
        $records = EmergencyResponseDetails::with(['departmentdetails', 'locationdetails'])->get();
        $reports = EmergencyDrillReportDetail::get();
        $schedule = $records->countBy(function ($record) {
            return EmergencyResponseDetails::scheduleStatus(optional($this->date($record->duedate))->format('Y-m-d'));
        });
        $metrics = ['Emergency responses' => $records->count(), 'Drills due' => $schedule->get('Due', 0),
            'Approaching due date' => $schedule->get('Near to Due', 0), 'Drill reports' => $reports->count()];

        return [$metrics, [
            'Readiness and scheduling' => [
                $this->chart('Drill schedule status', $schedule, 'doughnut'),
                $this->chart('Drill frequency', $this->counts($records, 'frequency'), 'doughnut'),
                $this->chart('Emergency responses by department', $records->countBy(function ($record) {
                    return $this->label(optional($record->departmentdetails)->departmentname);
                })),
                $this->chart('Emergency responses by location', $records->countBy(function ($record) {
                    return $this->label(optional($record->locationdetails)->name);
                })),
                $this->trend('Drills due by month', $records->pluck('duedate'), true),
            ],
            'Drill outcomes' => [
                $this->trend('Drill reports by month', $reports->pluck('drill_date')),
                $this->chart('Drill types', $this->counts($reports, 'drill_type')),
                $this->chart('Overall drill ratings', $this->counts($reports, 'drill_rating'), 'doughnut'),
                $this->chart('Procedure effectiveness', $this->counts($reports, 'procedure_effectiveness')),
                $this->chart('Drill communication', $this->counts($reports, 'drill_communication')),
                $this->chart('Evacuation speed ratings', $this->counts($reports, 'evacuation_speed')),
            ],
        ]];
    }

    public function calibration(?int $openedYear = null): array
    {
        $today = Carbon::today('Asia/Riyadh');
        $all = Calibration_instrument::with('departmentdetails')->get();
        $creationYear = fn ($instrument) => (int) optional($this->date($instrument->getRawOriginal('created_at')))->format('Y');
        $years = $all->map($creationYear)->filter()->unique()->values()->all();
        $records = $openedYear ? $all->filter(fn ($record) => $creationYear($record) === $openedYear) : $all;
        $department = fn ($record) => $record->departmentLabel() ?: 'Unassigned or other';
        $method = fn ($record) => $this->label(ucfirst(strtolower(trim((string) $record->Type))));
        $statusService = app(CalibrationStatus::class);
        $byStatus = $records->groupBy(function ($record) use ($statusService, $today) {
            $statusService->present($record, $today);
            $status = $statusService->classification($record, $today);
            return $status === Calibration_instrument::NEAR_TO_EXPIRED_STATUS ? 'Due within 30 days' : $status;
        });
        $counts = $byStatus->map->count();
        $expired = $byStatus->get('Expired', collect());
        $dueSoon = $byStatus->get('Due within 30 days', collect());
        $valid = $counts->get('Calibrated', 0) + $dueSoon->count();
        $metrics = [
            'Instruments' => $records->count(),
            'Calibrated' => $counts->get('Calibrated', 0),
            'Expired' => $expired->count(),
            'Due within 30 days' => $dueSoon->count(),
        ];
        $groups = [];
        foreach (['Expired', 'Due within 30 days', 'Under Calibration', 'Not Calibrated', 'No due date'] as $label) {
            $matching = $byStatus->get($label, collect());
            $groups[$label] = [
                'count' => $matching->count(),
                'records' => $matching->sortBy(fn ($record) => optional($this->date($record->Duedate))->format('Y-m-d') ?? '9999-12-31')
                    ->take(10)->map(function ($record) use ($department) {
                        $route = strtolower(trim((string) $record->Type)) === 'internal' ? 'int' : 'calibration.view.status';

                        return [
                            'reference' => $record->Instrument_no ?: 'Instrument '.$record->id,
                            'title' => $record->Instrument_desc,
                            'department' => $department($record),
                            'due' => optional($this->date($record->Duedate))->format('d-M-Y'),
                            'url' => route($route, ['val' => $record->id]),
                        ];
                    })->values()->all(),
            ];
        }
        $aging = collect(['1–30 days' => 0, '31–60 days' => 0, '61–90 days' => 0, '91+ days' => 0]);
        foreach ($expired as $record) {
            $due = $this->date($record->Duedate)->format('Y-m-d');
            $days = (int) $today->diffInDays(Carbon::parse($due, $today->timezone), true);
            $bucket = '91+ days';
            if ($days <= 30) {
                $bucket = '1–30 days';
            } elseif ($days <= 60) {
                $bucket = '31–60 days';
            } elseif ($days <= 90) {
                $bucket = '61–90 days';
            }
            $aging[$bucket] = $aging[$bucket] + 1;
        }
        $overview = [
            'asOf' => $today->format('d M Y'),
            'year' => $openedYear,
            'years' => $years,
            'groups' => $groups,
            'valid' => $valid,
            'active' => $records->count() - $counts->get('Obsolete', 0),
        ];

        return [$metrics, [
            'Renewals and calibration activity' => [
                $this->trend('Upcoming calibration due dates', $dueSoon->concat($byStatus->get('Calibrated', collect()))->pluck('Duedate'), true, $today),
                $this->calibrationActivityTrend($records->pluck('dateofcal'), $today),
                $this->chart('Expired calibration aging', $aging, 'bar', 'Days past the recorded calibration due date.'),
                $this->chart('Expired instruments by department', $expired->countBy($department)->sortDesc(), 'ranked', 'Departments ranked by expired instrument count.'),
                $this->stacked('Renewals due or approaching by department', $expired->concat($dueSoon), $department,
                    fn ($record) => $this->date($record->Duedate)->format('Y-m-d') < $today->toDateString() ? 'Expired' : 'Due within 30 days'),
                $this->stacked('Calibration status by department', $records, $department,
                    $this->calibrationStatusLookup($byStatus)),
            ],
            'Instrument profile' => [
                $this->chart('Instrument calibration status', $counts, 'stage-distribution'),
                $this->chart('Calibration methods', $records->countBy($method), 'stage-distribution'),
                $this->stacked('Calibration method by department', $records, $department, $method),
                $this->chart('Instrument calibration frequency', $this->counts($records, 'Frequency')->sortDesc(), 'ranked'),
                $this->chart('Instrument manufacturers', $this->counts($records, 'Instru_Manufacturer')->sortDesc(), 'ranked'),
                $this->chart('Instruments by custodian or location', $this->counts($records, 'Holder')->sortDesc(), 'ranked'),
            ],
        ], $overview];
    }

    private function calibrationActivityTrend(Collection $dates, Carbon $today): array
    {
        $dates = $dates->filter(function ($value) use ($today) {
            $date = $this->date($value);
            return $date && $date->format('Y-m-d') <= $today->toDateString();
        });
        $chart = $this->trend('Latest calibration dates by month', $dates, false, $today,
            'Latest recorded calibration per instrument. This month and the previous 11 months.');
        $yearCounts = $dates->countBy(fn ($value) => $this->date($value)->format('Y'));
        $years = collect(range($today->year - 4, $today->year))->mapWithKeys(fn ($year) => [
            ($year === $today->year ? $year.' YTD' : $year) => $yearCounts->get($year, 0),
        ]);
        $chart['series'] = ['Instruments' => $chart['series']['Records']];
        $chart['yearly'] = $this->chart('Latest calibration dates by year', $years, 'bar',
            'Latest recorded calibration per instrument. This year to date and the previous four years.');
        $chart['yearly']['series'] = ['Instruments' => $chart['yearly']['series']['Records']];

        return $chart;
    }

    private function calibrationStatusLookup(Collection $groups): callable
    {
        $statuses = [];
        foreach ($groups as $status => $records) {
            foreach ($records as $record) {
                $statuses[$record->id] = $status;
            }
        }
        return fn ($record) => $statuses[$record->id];
    }

    public function label($value): string
    {
        $label = trim((string) $value);
        return in_array(strtolower($label), ['', '-', '--', '—', 'null'], true) ? 'Unspecified' : $label;
    }

    private function counts(Collection $records, string $field): Collection
    {
        return $records->pluck($field)->countBy([$this, 'label']);
    }

    private function date($value): ?DateTimeImmutable
    {
        $value = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd-M-Y', 'Y-m-d H:i:s', 'd-m-Y h:i:s A'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && strcasecmp($date->format($format), $value) === 0) {
                return $date;
            }
        }

        return null;
    }

    private function incidentTrend(Collection $dates, ?int $openedYear): array
    {
        $today = Carbon::today('Asia/Riyadh');
        $start = $today->copy()->startOfYear();
        $end = $today->copy();
        if ($openedYear && $openedYear < $today->year) {
            $start->setYear($openedYear);
            $end = $start->copy()->endOfYear();
        }
        $yearsStart = $start->copy()->subYears(4);
        $dated = $dates->map(fn ($value) => $this->date($value))->filter()
            ->filter(fn ($date) => $date->format('Y-m-d') <= $end->toDateString());
        $months = $dated->countBy(fn ($date) => $date->format('Y-m'));
        $years = $dated->countBy(fn ($date) => $date->format('Y'));
        $monthly = [];
        $yearly = [];
        for ($month = $start->copy(); $month->lte($end); $month->addMonth()) {
            $monthly[$month->format('M Y')] = $months->get($month->format('Y-m'), 0);
        }
        for ($year = $yearsStart->year; $year <= $end->year; $year++) {
            $yearly[$year === $today->year ? $year.' YTD' : $year] = $years->get($year, 0);
        }
        $period = $start->format('d M Y').' – '.$end->format('d M Y');
        if (!$end->isSameDay($end->copy()->endOfMonth())) $period .= ' · '.$end->format('F').' partial';
        $chart = $this->chart('Incidents by month', collect($monthly), 'line', $period);
        $chart['series'] = ['Incidents' => array_values($monthly)];
        $chart['yearly'] = $this->chart('Incidents by year', collect($yearly), 'bar',
            $yearsStart->format('d M Y').' – '.$end->format('d M Y'));
        $chart['yearly']['series'] = ['Incidents' => array_values($yearly)];
        return $chart;
    }

    private function trend(string $title, Collection $dates, bool $upcoming = false, ?Carbon $today = null, ?string $note = null): array
    {
        $today = $today ?? Carbon::today();
        $start = $today->copy()->startOfMonth()->subMonths($upcoming ? 0 : 11);
        $counts = $dates->map(function ($value) use ($upcoming, $today) {
            $date = $this->date($value);
            if ($upcoming && $date && $date->format('Y-m-d') < $today->toDateString()) {
                return null;
            }

            return optional($date)->format('Y-m');
        })->filter()->countBy();
        $months = collect(range(0, 11))->mapWithKeys(function ($offset) use ($start, $counts) {
            $month = $start->copy()->addMonths($offset);
            return [$month->format('M Y') => $counts->get($month->format('Y-m'), 0)];
        });

        return $this->chart($title, $months, 'line', $note ?? ($upcoming ? 'This month and the next 11 months, from today.' : 'This month and the previous 11 months.'));
    }

    private function chart(string $title, Collection $counts, string $type = 'horizontalBar', ?string $note = null): array
    {
        if (in_array($type, ['horizontalBar', 'doughnut'], true)) {
            $counts = $counts->sortDesc();
            if ($counts->count() > 12) {
                $counts = $counts->take(12)->put('Remaining categories', $counts->slice(12)->sum());
            }
        }

        return ['title' => $title, 'type' => $type, 'note' => $note, 'labels' => $counts->keys()->all(),
            'series' => ['Records' => $counts->values()->all()]];
    }

    private function stacked(string $title, Collection $records, callable $group, callable $series): array
    {
        $groups = $records->groupBy($group)->sortByDesc(function ($rows) {
            return $rows->count();
        });
        if ($groups->count() > 12) {
            $groups = $groups->take(12)->put('Remaining departments', $groups->slice(12)->collapse());
        }
        $counts = $groups->map(function ($rows) use ($series) {
            return $rows->countBy($series);
        });
        $labels = $records->countBy($series)->keys();
        $datasets = $labels->mapWithKeys(function ($label) use ($counts) {
            return [$label => $counts->map(function ($group) use ($label) {
                return $group->get($label, 0);
            })->values()->all()];
        });

        return ['title' => $title, 'type' => 'horizontalBar', 'note' => null,
            'labels' => $counts->keys()->all(), 'series' => $datasets->all()];
    }
}
