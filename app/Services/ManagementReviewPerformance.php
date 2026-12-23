<?php

namespace App\Services;

use App\Departments;

class ManagementReviewPerformance
{
    public function insights(array $inputs, array $actions, int $year): array
    {
        $inputs = collect($inputs)->keyBy('source');
        $insights = [];
        $objective = $inputs->get('objective-targets');
        if (!empty($objective['monthly_comparison'])) {
            $periods = $objective['monthly_comparison'];
            $previous = \Carbon\Carbon::createFromFormat('!Y-m', $periods['previous'])->format('M Y');
            $latest = \Carbon\Carbon::createFromFormat('!Y-m', $periods['latest'])->format('M Y');
            $insights[] = [
                'title' => 'Monthly objective attainment',
                'evidence' => sprintf('%d of %d met in %s and %d of %d in %s, among objectives assessed in both months.',
                    $periods['previousMet'], $periods['assessed'], $previous, $periods['latestMet'], $periods['assessed'], $latest),
                'links' => [
                    ['Objective analysis', route('objectives.analysis')],
                    ['Targets missed', '#review-input-objective-targets'],
                ],
            ];
        } elseif (!empty($objective['totals']['approved'])) {
            $totals = $objective['totals'];
            $assessed = $totals['met'] + $totals['below'];
            $insights[] = [
                'title' => 'Current objective results',
                'evidence' => ($assessed
                    ? sprintf('%d of %d assessed objectives met their target.', $totals['met'], $assessed)
                    : 'No approved objective has an assessable target result yet.')
                    .' '.sprintf('%d approved objectives have no numeric result.', $totals['unreported']),
                'links' => [
                    ['Targets missed', $objective['url']],
                    ['Missing results', $inputs->get('objective-results')['url']],
                ],
            ];
        }

        $audit = $inputs->get('overdue-audit')['department_counts'] ?? collect();
        $corrective = $inputs->get('overdue-corrective')['department_counts'] ?? collect();
        $overlap = $audit->keys()->intersect($corrective->keys())->filter(fn ($id) => (int) $id > 0)
            ->sortByDesc(fn ($id) => (int) $audit[$id] + (int) $corrective[$id]);
        if ($overlap->isNotEmpty()) {
            $department = Departments::whereKey($overlap->first())->first(['id', 'departmentname']);
            if ($department) {
                $insights[] = [
                    'title' => 'Overdue work in '.$department->departmentname,
                    'evidence' => sprintf('%d overdue audit findings and %d overdue corrective actions. Review both queues to identify shared blockers.',
                        $audit[$department->id], $corrective[$department->id]),
                    'links' => [
                        ['Audit findings', route('action.viewlist', ['view' => 'overdue', 'department' => $department->id])],
                        ['Corrective actions', route('corrective.viewlist', ['analysis_scope' => 'overdue', 'department' => $department->id])],
                    ],
                ];
            }
        }

        $total = $actions['open'] + $actions['completed'];
        if ($total) {
            $insights[] = [
                'title' => $year.' meeting follow-up',
                'evidence' => sprintf('%d of %d tracked actions are complete and %d are overdue. Includes open decisions carried forward from earlier years.',
                    $actions['completed'], $total, $actions['overdue']),
                'links' => [
                    ['View follow-up', route('management.actions', ['year' => $year, 'carry' => 1])],
                    ['Overdue only', route('management.actions', ['year' => $year, 'carry' => 1, 'status' => 'overdue'])],
                ],
            ];
        }

        return $insights;
    }
}
