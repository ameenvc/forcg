<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentSubmission
{
    public static function items(Request $request, string $idField, array $rules): array
    {
        $validation = ['posted' => 'required|integer|min:1', $idField => 'required|array|min:1',
            $idField.'.*' => 'required|integer|min:1|distinct'];
        foreach ($rules as $field => $rule) {
            $validation[$field] = 'required|array';
            $validation[$field.'.*'] = $rule;
        }
        $input = $request->validate($validation);
        $rows = [];
        foreach ($input[$idField] as $index => $id) {
            foreach ($rules as $field => $rule) {
                if (!array_key_exists($index, $input[$field])) {
                    throw ValidationException::withMessages([$field => 'Complete each assessment item before submitting.']);
                }
                $rows[(int) $id][$field] = $input[$field][$index];
            }
        }

        return $rows;
    }

    public static function verifyItems(array $rows, $savedIds, string $idField): void
    {
        $ids = $savedIds->all();
        if (array_diff($ids, array_keys($rows)) || array_diff(array_keys($rows), $ids)) {
            throw ValidationException::withMessages([$idField => 'The assessment items changed. Reopen the assessment and try again.']);
        }
    }

    public static function event(Request $request, string $module, int $id, string $stage, string $outcome, ?string $comments = null): void
    {
        DB::table('assessment_workflow_events')->insert([
            'module' => $module, 'assessment_id' => $id, 'actor_id' => $request->user()->id,
            'actor_name' => $request->user()->name, 'stage' => $stage, 'outcome' => $outcome,
            'comments' => $comments, 'occurred_at' => now(),
        ]);
    }

    public static function log(Request $request, string $activity): void
    {
        $user = $request->user();
        $now = now();
        DB::table('viewactivity')->insert([
            'name' => $user->name, 'email' => $user->email, 'date' => $now->format('Y-m-d'),
            'time' => $now->format('H:i:s'), 'type' => 'user', 'activity' => $activity,
        ]);
    }
}
