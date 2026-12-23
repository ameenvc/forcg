<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ChangeLogController extends ContextController
{
    protected function isChangeLogRequest(Request $request): bool
    {
        return true;
    }

    public function showRecord(Request $request, int $id)
    {
        return $this->record('changes', $id, $request);
    }

    public function exportRegister(Request $request, string $format)
    {
        return $this->export('changes', $format, $request);
    }
}
