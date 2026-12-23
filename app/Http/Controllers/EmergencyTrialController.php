<?php

namespace App\Http\Controllers;

use App\Services\EmergencyResponseTrial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmergencyTrialController extends Controller
{
    public function show(EmergencyResponseTrial $trial)
    {
        $mode = $trial->mode();
        if ($mode === 'full') {
            return redirect()->route('emergency.register');
        }
        abort_unless(in_array($mode, ['preview', 'trial'], true), 404);
        $settings = DB::table(EmergencyResponseTrial::SETTINGS)->where('id', 1)->first();
        $remaining = $trial->remaining();
        $canUse = $mode === 'trial' && $trial->canUse();
        $records = $canUse ? \App\EmergencyResponseDetails::whereIn('id',
            DB::table(EmergencyResponseTrial::RECORDS)->select('record_id'))->orderByDesc('id')
            ->get(['id','emergency_situation_name','drill_date_next','status']) : collect();
        $model = DB::table('modenadisable')->first();

        return response()->view('user.emergencyresponse.trial', compact('model','mode','settings','remaining','canUse','records'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function requestAccess(EmergencyResponseTrial $trial)
    {
        abort_unless(Auth::guard('web')->check() && !Auth::guard('admin')->check() && $trial->ready(), 403);
        if (!$trial->requestAccess((int) Auth::guard('web')->id())) {
            return back()->with('trial_status', 'An Emergency Response access request is already pending.');
        }

        $recipients = \App\Services\ModuleMailer::reminderRecipients(DB::table('admins')->pluck('email')->all());
        $sent = false;
        if ($recipients) {
            try {
                Mail::raw("A user requested access to Emergency Response. Review the request in cgbod:\n".route('emergency.trial'), function ($message) use ($recipients) {
                    $message->bcc($recipients)->subject('cgbod Emergency Response access request');
                });
                $sent = true;
            } catch (\Throwable $error) {
                Log::warning('Emergency trial notification unavailable', ['exception'=>get_class($error)]);
            }
        }

        return back()->with('trial_status', $sent ? 'Access requested. Your company admins were notified.'
            : 'Access requested. Company admins can view it in cgbod. The email could not be sent.');
    }

    public function setMode(Request $request, EmergencyResponseTrial $trial)
    {
        abort_unless(Auth::guard('superadmin')->check() && $trial->ready(), 403);
        $mode = $request->validate(['mode'=>'required|in:off,preview,trial'])['mode'];
        DB::transaction(function () use ($mode) {
            $company = DB::table('modenadisable')->lockForUpdate()->first();
            abort_unless($company && !(int) $company->emergencyresponse, 409);
            DB::table(EmergencyResponseTrial::SETTINGS)->where('id', 1)->update([
                'mode'=>$mode, 'requested_at'=>null, 'requested_by'=>null,
            ]);
        });

        return back()->with('emergency_trial_status', 'Emergency Response pilot settings saved.');
    }
}
