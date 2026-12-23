<?php

namespace App\Services;

use App\Helpers\SafetyDisplay;
use App\HseIssue;
use App\Nearmiss;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class SafetyOverview
{
    public const PERSONAL_STAGES = [
        'Awaiting actions', 'Actions Proposed', 'Action Reviewed, OK', 'Action Reviewed, Not OK',
        'rejected', 'Need More Action', 'Actions Completed',
    ];
    public const REVIEW_STAGES = ['Actions Proposed', 'Under Review', 'Entry Under Review', 'Initial Review', 'Guest Submitted'];
    public const GROUPS = ['overdue', 'review', 'closure'];

    public $module;
    public $observation;
    public $dueField;
    public $name;
    public $record;
    public $records;
    public $category;

    public function __construct(string $module)
    {
        $this->module = $module;
        $this->observation = $module === 'hseobservation';
        $this->dueField = $this->observation ? 'duedate' : 'targetdate';
        $this->name = $this->observation ? 'HSE Observation' : 'Near Miss';
        $this->record = $this->observation ? 'observation' : 'near miss';
        $this->records = $this->observation ? 'observations' : 'near misses';
        $this->category = $this->observation ? 'category' : 'area';
    }

    public function query()
    {
        $query = ($this->observation ? HseIssue::query() : Nearmiss::query())
            ->whereIn('status', ['open', 'closed', 'closed after due']);
        if ($this->observation) {
            $query->where('category', '!=', 'Near Miss')->with('hseCategory:id,categoryname');
        } else {
            $query->with(['subdiv' => function ($area) {
                $area->withTrashed()->select('id', 'name');
            }]);
        }
        return $query;
    }

    public function typeLabels()
    {
        return $this->observation
            ? DB::table('hsetypes')->pluck('hsetype', 'id')
            : DB::table('nearmisstypes')->pluck('name', 'name');
    }

    public function departmentValues(int $id, ?string $name): array
    {
        return !$this->observation && $name ? [(string) $id, $name] : [(string) $id];
    }

    public function filterDepartment($records, $department)
    {
        $id = filter_var($department, FILTER_VALIDATE_INT);
        if ($id <= 0) {
            return $records;
        }
        $values = $this->departmentValues($id, DB::table('departments')->where('id', $id)->value('departmentname'));
        return $records->filter(function ($record) use ($values) {
            return in_array((string) $record->department, $values, true);
        })->values();
    }

    public function filterCreatedYear($records, $year)
    {
        $year = filter_var($year, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1900, 'max_range' => 9998]]);
        if (!$year) {
            return $records;
        }

        return $records->filter(function ($record) use ($year) {
            $created = self::date(substr((string) $record->getRawOriginal('created_at'), 0, 10));
            return $created && (int) substr($created, 0, 4) === $year;
        })->values();
    }

    public function categoryLabel($record): string
    {
        if ($this->observation) {
            return trim((string) ($record->hseCategory->categoryname ?? $record->category)) ?: 'Not recorded';
        }

        $area = trim((string) ($record->subdiv->name ?? ''));
        $legacy = trim((string) $record->area);
        return $area ?: ($legacy && !is_numeric($legacy) ? $legacy : 'Not recorded');
    }

    public function groups($record, ?string $deadline, string $today): array
    {
        $groups = [];
        if ($deadline && $deadline < $today) {
            $groups[] = 'overdue';
        }
        if (in_array($record->processstage, self::REVIEW_STAGES, true)) {
            $groups[] = 'review';
        }
        if ($record->processstage === 'Actions Completed' || (!$this->observation && $record->impl_status === 'Completed-100%')) {
            $groups[] = 'closure';
        }
        return $groups;
    }

    public static function date($value): ?string
    {
        $value = trim((string) $value);
        foreach (['Y-m-d', 'Y-m-d H:i:s', 'd-m-Y', 'd/m/Y', 'd-m-Y h:i:s A'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && strcasecmp($date->format($format), $value) === 0) {
                return $date->format('Y-m-d');
            }
        }
        return null;
    }

    public function stageLabel($record): string
    {
        return SafetyDisplay::stage($record->processstage) ?: 'Not recorded';
    }

    public function filterQueue($records, $group)
    {
        if (!in_array($group, self::GROUPS, true)) {
            return $records;
        }
        $today = today('Asia/Riyadh')->toDateString();
        return $records->filter(function ($record) use ($group, $today) {
            return in_array($group, $this->groups($record, self::date($record->{$this->dueField}), $today), true);
        })->values();
    }
}
