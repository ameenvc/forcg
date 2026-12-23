<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use DB;
use App\User;
use App\Admin;
use App\Models\AppConfiguration;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function legacyProfile(Request $request)
    {
        return redirect()->route($request->g === 'user' ? 'user.profile' : 'admin.profile');
    }

    public function userProfile()
    {
        return $this->showProfile('user');
    }

    public function adminProfile()
    {
        return $this->showProfile('admin');
    }

    private function showProfile(string $profileGuard)
    {
        $models = DB::table('modenadisable')->first();
        $layout = $profileGuard === 'user' ? 'layouts.backend' : 'admin.nav';
        $isProfileAdmin = Auth::guard('admin')->check();
        $profilePrivilegeGroups = app(\App\Services\ProfilePrivileges::class)->groupedForActor(Auth::user());
        $mfa = AppConfiguration::where('meta_key', 'enable_mfa')->first();
        $account = app(\App\Services\ProfileAccountSummary::class)->forAccount(Auth::user(), Auth::guard('admin')->check(), $mfa);
        $champion = null;
        $onTimeStreak = null;
        $employee = Auth::guard('web')->user();
        if ($isProfileAdmin) {
            $linked = User::where('email', Auth::guard('admin')->user()->email)->where('approved', 1)->limit(2)->get();
            $employee = $linked->count() === 1 ? $linked->first() : null;
        }
        if ($employee instanceof User) {
            $champion = app(\App\Services\ChampionEvidence::class)->forEmployee($models, $employee);
            $active = array_keys(array_filter(config('my_board.modules', []),
                fn ($meta, $key) => (int) ($models->{$key} ?? 0) === 1, ARRAY_FILTER_USE_BOTH));
            if ($active) {
                $onTimeStreak = app(\App\Services\MyBoard\MyBoardService::class)->snapshot($employee, $active)['on_time_streak'];
            }
        }
        $quarterlyAwards = $employee instanceof User
            ? app(\App\Services\QuarterlyChampionAwards::class)->ownAwards($employee->id) : collect();

        $quarterlyAwardTitles = \App\Services\QuarterlyChampionAwards::TITLES;
        $posterCompanyLogo = ($champion || !empty($onTimeStreak['earned']) || $quarterlyAwards->isNotEmpty())
            ? app(\App\Services\ExportBranding::class)->resolve()['logo'] : null;
        $linkedin = app(\App\Services\LinkedinConnection::class);
        $linkedinSetupIssues = $linkedin->setupIssues();
        $linkedinAvailable = $linkedinSetupIssues === [];
        $linkedinPublishingReady = $linkedinAvailable && \Illuminate\Support\Facades\Schema::hasTable('linkedin_post_attempts');
        if ($linkedinAvailable && !$linkedinPublishingReady) {
            $linkedinSetupIssues[] = 'The LinkedIn publishing migration is pending.';
        }
        $signedInAccount = Auth::user();
        $linkedinAccount = $linkedin->status($signedInAccount instanceof User ? 'web' : 'admin', (int) $signedInAccount->id);
        $linkedinConnected = $linkedinAccount && \Carbon\Carbon::parse($linkedinAccount->expires_at)->isFuture();
        $linkedinPublishing = $linkedinConnected && $linkedinPublishingReady;

        return view('profile.edit', compact('layout', 'account', 'profileGuard', 'profilePrivilegeGroups', 'isProfileAdmin', 'champion', 'onTimeStreak', 'quarterlyAwards', 'quarterlyAwardTitles', 'posterCompanyLogo', 'linkedinAvailable', 'linkedinSetupIssues', 'linkedinAccount', 'linkedinConnected', 'linkedinPublishing'))->with('model', $models);
    }

    public function update(Request $request)
    {
        $models = DB::table('modenadisable')->First();
        $validator = Validator::make($request->all(), [
            'profile_pic' => 'nullable|mimes:jpeg,png,jpg',
        ],[
            'profile_pic.mimes' => 'The profile picture must be a file of type: jpeg, png, jpg',
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()->with('model', $models);
        } else {
            $id = User::where('email',Auth::user()->email)->value('id');
            if ($request->hasfile('profile_pic')) {
                abort_unless($id, 403);
                $avatar = $request->file('profile_pic');
                $filename = $id . '_' . time() . '.' . $avatar->getClientOriginalExtension();
                $destination_path = public_path('storage/profile');
                if (!is_dir($destination_path)) mkdir($destination_path, 0755, true);
                $avatar->move($destination_path, $filename);
                Admin::where('email',Auth::user()->email)->update(['profile_picture' => $filename]);
                User::where('id',$id)->update(['profile_picture'=>$filename]);
            }
            session()->flash('msg', 'Profile Updated Successfully');
            return redirect()->back();
        }
    }

    public function removeAvatar(Request $request)
    {
        $email = Auth::user()->email;
        User::where('email', $email)->update(['profile_picture' => null]);
        Admin::where('email', $email)->update(['profile_picture' => null]);
        return redirect()->route($request->g === 'user' ? 'user.profile' : 'admin.profile')
            ->with('msg', 'Profile photo removed successfully');
    }

    public function passwordAndSecurity(Request $request)
    {
        $models = DB::table('modenadisable')->First();
        $layout = $request->g == 'user'
            ? 'layouts.backend'
            : 'admin.nav';
        $mfa = AppConfiguration::where('meta_key', 'enable_mfa')->first();

        $profileGuard = $request->g == 'user' ? 'user' : 'admin';
        $account = app(\App\Services\ProfileAccountSummary::class)->forAccount(Auth::user(), Auth::guard('admin')->check(), $mfa);
        return view('profile.password_and_security', compact('layout', 'mfa', 'account', 'profileGuard'))->with('model', $models);
    }

    public function changePassword(Request $request)
    {
        $models = DB::table('modenadisable')->First();
        if (!(Hash::check($request->get('current-password'), Auth::user()->password))) {
            // The passwords matches
            return redirect()->back()->with("error", "Your current password does not matches with the password you provided. Please try again.");
        }

        if (strcmp($request->get('current-password'), $request->get('new-password')) == 0) {
            //Current password and new password are same
            return redirect()->back()->with("error", "New Password cannot be same as your current password. Please choose a different password.");
        }

        $validatedData = $request->validate([
            'current-password' => 'required',
            'new-password' => 'required|string|min:6|confirmed',
        ]);
        // Change Password

        $user = Auth::user();
        $user->password = bcrypt($request->get('new-password'));
        $user->save();

        if (Auth::guard('admin')->check()) {
            $users = DB::table('users')
            ->where('email', Auth::user()->email)
            ->get();
            if (!empty($users)) {
                DB::table('users')
                    ->where('email', Auth::user()->email)
                    ->update(['password' => bcrypt($request->get('new-password'))]);
            }
        }
        return redirect()
            ->back()
            ->with('model', $models)
            ->with('success', 'Password changed successfully !');
    }
}
