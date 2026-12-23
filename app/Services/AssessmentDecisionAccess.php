<?php

namespace App\Services;

use App\Environment;
use App\Ohs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AssessmentDecisionAccess
{
    public function authorize(Request $request, bool $environmental, string $stage): void
    {
        if ($request->isMethod('post')) {
            $input = $request->validate(['posted' => 'required|integer|min:1', 'question' => 'required|in:1,2']);
            $id = $input['posted'];
        } else {
            $id = $request->route('id') ?? $request->query('val');
            abort_unless(is_scalar($id) && ctype_digit((string) $id) && (int) $id > 0, 404);
        }

        $record = $environmental ? Environment::where('Eid', $id)->firstOrFail() : Ohs::findOrFail($id);
        $user = $request->user();
        abort_unless($user && $user->email, 403);
        if ($stage === 'periodic') {
            $allowed = Gate::allows($environmental ? 'enviaspect-secondary-review' : 'ohsrisk-secondary-review');
            if (!$allowed && !$environmental) {
                $allowed = DB::table('departments')->where('id', $record->department)->where('hod', $user->email)->exists()
                    || DB::table('ohs_riskowners')->where('ohs_id', $id)->where('user_id', $user->id)->exists();
            }
        } else {
            $allowed = DB::table($environmental ? 'envireviewers' : 'hses')->where('email', $user->email)->exists();
        }
        abort_unless($allowed, 403);
        $status = $environmental ? $record->status : $record->risk_status;
        abort_unless($status === ($stage === 'initial' ? 'Review Pending' : 'Reviewed'), 409, 'This assessment has moved to another workflow stage. Reopen the register to see its current status.');
    }
}
