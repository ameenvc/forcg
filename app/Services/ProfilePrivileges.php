<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProfilePrivileges
{
    private const GATE_LABELS = [
        'select-register-records' => 'Select records in registers',
        'enable-all' => 'Access all modules',
        'edit-all' => 'Edit records across modules',
        'delete-all' => 'Delete records across modules',
        'enable-dashboard' => 'Access dashboard',
    ];

    private const LEGACY_ROLES = [
        \App\Near::class => ['Near Miss', 'Near Miss reviewer'],
        \App\Calibrationreviewer::class => ['Calibration', 'Calibration reviewer'],
        \App\Doccontroller::class => ['Document Management', 'Document controller'],
        \App\Legalcoordinator::class => ['Compliance', 'Legal coordinator'],
        \App\Escalateriskreceiver::class => ['Enterprise Risk', 'Escalated risk recipient'],
        \App\Hse::class => ['HSE Observations', 'HSE reviewer'],
        \App\IncidentReviewer::class => ['Incident Reporting', 'Incident reviewer'],
        \App\IncidentApprover::class => ['Incident Reporting', 'Incident approver'],
        \App\Representative::class => ['Across modules', 'Management representative'],
        \App\Issuereviewer::class => ['NCR & Corrective Actions', 'Corrective issue reviewer'],
        \App\Internalaudit::class => ['Audit Management', 'Internal audit responsibility'],
        \App\Archiveprivilege::class => ['Across modules', 'Archive records'],
        \App\Riskreviewer::class => ['Enterprise Risk', 'Risk reviewer'],
        \App\Closurereviewer::class => ['Opportunities', 'Closure reviewer'],
        \App\Managements::class => ['Management Review', 'Management review responsibility'],
        \App\Complaintreviewer::class => ['Customer Complaints', 'Complaint reviewer'],
        \App\Complaintregister::class => ['Customer Complaints', 'Complaint register responsibility'],
        \App\Changerequestreviewer::class => ['Change Requests', 'Change request reviewer'],
        \App\Changerequestapprove::class => ['Change Requests', 'Change request approver'],
        \App\Wastereviewer::class => ['Waste Management', 'Waste reviewer'],
        \App\Wasteapprover::class => ['Waste Management', 'Waste approver'],
        \App\Wastedisposalsalesauthority::class => ['Waste Management', 'Waste disposal sales authority'],
        \App\Envireviewer::class => ['Environmental Aspects', 'Environmental reviewer'],
        \App\Trainingcoordinators::class => ['Human Resources', 'Training coordinator'],
        \App\Mainreviewer::class => ['Maintenance', 'Maintenance reviewer'],
        \App\Mainelectrical::class => ['Maintenance', 'Electrical maintenance responsibility'],
        \App\Maininstrument::class => ['Maintenance', 'Instrument maintenance responsibility'],
        \App\CompanyDoctor::class => ['Occupational Health', 'Company doctor'],
        \App\Supplierapprovers::class => ['Vendor Management', 'Supplier approver'],
    ];

    private const MODULES = [
        'audit' => 'Audit Management', 'calibration' => 'Calibration', 'compliance' => 'Compliance',
        'complaint' => 'Customer Complaints', 'context' => 'Context of the Organization',
        'corrective' => 'NCR & Corrective Actions', 'customer' => 'Customer Management',
        'doc' => 'Document Management', 'document' => 'Document Management',
        'elearning' => 'E-learning', 'emergency' => 'Emergency Response', 'energy' => 'Energy Management',
        'envi' => 'Environmental Aspects', 'enviaspect' => 'Environmental Aspects',
        'health' => 'Health and Safety Risk', 'hr' => 'Human Resources',
        'hse' => 'HSE Observations', 'hsr' => 'Health and Safety Risk', 'ohsrisk' => 'Health and Safety Risk',
        'incident' => 'Incident Reporting', 'maintenance' => 'Maintenance', 'management' => 'Management Review',
        'nearmiss' => 'Near Miss', 'objective' => 'Objectives', 'occhealth' => 'Occupational Health',
        'doctor' => 'Occupational Health', 'opportunity' => 'Opportunities', 'risk' => 'Enterprise Risk',
        'vendor' => 'Vendor Management', 'waste' => 'Waste Management',
    ];

    public function forActor($actor): array
    {
        $groups = $this->groupedForActor($actor);
        $grants = array_values(array_unique(array_merge([], ...array_values($groups))));
        natcasesort($grants);

        return array_values($grants);
    }

    public function groupedForActor($actor): array
    {
        if (!filled($actor->email ?? null)) {
            return [];
        }

        $groups = [];
        $permissions = app(RequestPermissions::class);
        if (Schema::hasTable('users') && Schema::hasTable('user_gates') && ($user = $permissions->userFor($actor))) {
            foreach ($permissions->records($user->id)->pluck('key')->filter()->unique() as $key) {
                $groups[$this->moduleFor($key)][] = $this->labelFor($key);
            }
        }

        foreach (self::LEGACY_ROLES as $model => [$module, $label]) {
            $table = (new $model)->getTable();
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'email')
                && DB::table($table)->where('email', $actor->email)->exists()) {
                $groups[$module][] = $label;
            }
        }

        uksort($groups, 'strnatcasecmp');
        foreach ($groups as &$grants) {
            $grants = array_unique($grants);
            natcasesort($grants);
            $grants = array_values($grants);
        }
        unset($grants);

        return $groups;
    }

    private function moduleFor(string $key): string
    {
        if (isset(self::GATE_LABELS[$key])) {
            return 'Across modules';
        }

        if (in_array($key, ['manage-risk-ai-knowledge', 'escalate-risk-button-access'], true)) {
            return 'Enterprise Risk';
        }

        $scope = preg_replace('/^(add|edit|delete|change|review|approve)-/', '', $key);

        return self::MODULES[Str::before($scope, '-')] ?? 'Other permissions';
    }

    private function labelFor(string $key): string
    {
        if (isset(self::GATE_LABELS[$key])) {
            return self::GATE_LABELS[$key];
        }
        if ($key === 'delete-risk') {
            return 'Archive and restore risks';
        }
        if (Str::endsWith($key, '-all-pages') && !Str::startsWith($key, 'energy-')) {
            return 'Access module';
        }
        if (Str::endsWith($key, '-analysis-page')) {
            return 'View analysis';
        }

        return EnergyPermissions::all()[$key] ?? Str::title(str_replace(['-', '_'], ' ', $key));
    }
}
