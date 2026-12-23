<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuditChecklistAttachments
{
    public function detach(array $ids, array $checkpointIds): array
    {
        if (!$ids) return [];
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $files = DB::table('audit_checklist_new_record_file_details')->whereIn('id', $ids)->whereIn('record_details_id', $checkpointIds)->lockForUpdate()->get();
        if ($files->count() !== count($ids)) {
            throw ValidationException::withMessages(['remove_file_ids' => 'An attachment changed or does not belong to this checklist. Reload before removing it.']);
        }
        DB::table('audit_checklist_new_record_file_details')->whereIn('id', $ids)->whereIn('record_details_id', $checkpointIds)->delete();
        return $files->pluck('file_name')->all();
    }

    public function cleanup(array $names, ?string $directory = null): void
    {
        $directory = $directory ?? public_path('storage/Auditchecklist');
        foreach (array_unique($names) as $name) {
            if (!$name || basename($name) !== $name || DB::table('audit_checklist_new_record_file_details')->where('file_name', $name)->exists()) continue;
            $path = $directory . '/' . $name;
            if (is_file($path) && !is_link($path) && !@unlink($path)) {
                \Illuminate\Support\Facades\Log::warning('Detached audit evidence could not be removed from storage.');
            }
        }
    }
}
