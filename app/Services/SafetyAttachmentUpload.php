<?php

namespace App\Services;

use App\HseIssue;
use App\Nearmiss;
use Illuminate\Http\Request;

class SafetyAttachmentUpload
{
    public function store(Request $request, int $id, bool $observation, AttachmentFiles $files): int
    {
        $fields = ['fileToUpload' => 'action_file', 'fileToUpload1' => $observation ? 'issue_file' : 'file'];
        if ($observation) {
            return $files->append($request, 'issue_hse', [
                'fileToUpload' => ['multiplehseactions', 'action_file'],
                'fileToUpload1' => ['multiplehseissues', 'issue_file'],
            ], ['id' => $id], function () use ($id) {
                HseIssue::where(function ($query) {
                    $query->where('category', '!=', 'Near Miss')->orWhereNull('category');
                })->whereIn('status', ['open', 'closed', 'closed after due'])->lockForUpdate()->findOrFail($id);
            });
        }

        return $files->save($request, array_keys($fields), public_path('storage/nearmiss'),
            function (array $names) use ($id, $fields) {
                $record = Nearmiss::whereIn('status', ['open', 'closed', 'closed after due'])->lockForUpdate()->findOrFail($id);
                $count = 0;
                foreach ($names as $field => $uploads) {
                    $column = $fields[$field];
                    $existing = array_filter(explode(',', (string) $record->$column));
                    $record->$column = implode(',', array_merge($existing, $uploads));
                    $count += count($uploads);
                }
                $record->save();
                return $count;
            }, true);
    }
}
