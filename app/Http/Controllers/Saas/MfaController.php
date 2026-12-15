<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Tenancy\PlatformAccess;
use App\Tenancy\PlatformMfa;
use App\Tenancy\StepUpReplay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class MfaController extends Controller
{
    public function form(Request $request, PlatformMfa $mfa)
    {
        $admin = auth('superadmin')->user();
        $secret = null;
        if (!$admin->mfa_confirmed_at) {
            $pending = $request->session()->get('saas.enrollment');
            if (!$pending || $pending['id'] !== $admin->id || $pending['until'] < time()) {
                $pending = ['id' => $admin->id, 'secret' => Crypt::encryptString($mfa->newSecret()), 'until' => time() + 600];
                $request->session()->put('saas.enrollment', $pending);
            }
            $secret = Crypt::decryptString($pending['secret']);
        }
        $qrSvg = null;
        if ($secret !== null) {
            try {
                $qrSvg = $mfa->enrollmentQrSvg($admin->email, $secret);
            } catch (\Throwable $e) {
                // Fall back to manual entry; never log the secret or the URI that contains it.
                $qrSvg = null;
            }
        }
        return response()->view('saas.mfa', compact('admin', 'secret', 'qrSvg'))->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request, PlatformMfa $mfa)
    {
        $data = $request->validate(['code' => 'required|string|max:32']);
        $admin = auth('superadmin')->user();
        $enrolling = !$admin->mfa_confirmed_at;
        $secret = null;
        if ($enrolling) {
            $pending = $request->session()->get('saas.enrollment');
            if (!$pending || $pending['id'] !== $admin->id || $pending['until'] < time()) {
                return back()->withErrors(['code' => 'Setup expired. Reload the page and try again.']);
            }
            $secret = Crypt::decryptString($pending['secret']);
        }
        if (!$mfa->verify($admin, trim($data['code']), $secret)) {
            PlatformAccess::audit('mfa_failed', $admin->id);
            return back()->withErrors(['code' => 'The code is invalid, expired, or already used.']);
        }
        $admin->refresh();
        $request->session()->forget('saas.enrollment');
        $request->session()->regenerate();
        $request->session()->put(['saas.mfa_id' => $admin->id, 'saas.mfa_version' => $admin->security_version,
            'saas.auth_version' => $admin->security_version, 'saas.mfa_at' => time()]);
        PlatformAccess::audit($enrolling ? 'mfa_enrolled' : 'mfa_verified', $admin->id);
        if ($enrolling) {
            $request->session()->flash('saas.recovery_codes', $mfa->generateRecoveryCodes($admin));
            return redirect()->route('saas.recovery.codes');
        }
        if (StepUpReplay::has($request, $admin)) {
            return redirect()->route('saas.mfa.continue');
        }
        return redirect()->route('saas.tenants.index')->with('status', 'Verification complete.');
    }

    /** Re-submit the action that was interrupted by the step-up, once, with a fresh CSRF token. */
    public function resume(Request $request)
    {
        $pending = StepUpReplay::take($request, auth('superadmin')->user());
        if (!$pending) { return redirect()->route('saas.tenants.index'); }
        PlatformAccess::audit('stepup_action_resumed', auth('superadmin')->id(), ['route' => $pending['route']]);
        return response()->view('saas.mfa-continue', compact('pending'))->header('Cache-Control', 'no-store');
    }

    public function codes(Request $request)
    {
        $codes = $request->session()->get('saas.recovery_codes');
        if (!$codes) { return redirect()->route('saas.tenants.index'); }
        return response()->view('saas.recovery-codes', compact('codes'))->header('Cache-Control', 'no-store');
    }
}
