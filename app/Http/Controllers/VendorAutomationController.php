<?php

namespace App\Http\Controllers;

use App\Services\VendorWorkflow;
use App\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class VendorAutomationController extends Controller
{
    public const QUALIFICATIONS = ['iso' => 'ISO certificate', 'insurance' => 'Insurance', 'license' => 'License'];

    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public static function canView(): bool
    {
        return auth('admin')->check() || (auth()->id() && (int) auth()->id() === (int) config('vendor_automation.owner_id')
            && Gate::any(['vendor-all-pages', 'enable-all']));
    }

    public function index()
    {
        abort_unless(self::canView() && isModuleEnabled('vendormanagement'), 403);
        abort_unless(Schema::hasTable('vendor_automation_alerts'), 503);
        $alerts = DB::table('vendor_automation_alerts as alert')
            ->leftJoin('vendor', 'vendor.id', '=', 'alert.vendor_id')->whereNull('alert.resolved_at')
            ->where(function ($query) { $query->whereNull('alert.vendor_id')->orWhere('vendor.is_deleted', false); })
            ->orderByDesc('alert.last_seen')->paginate(25, ['alert.*', 'vendor.vendor_name']);
        $feed = DB::table('vendor_feed_runs')->orderByDesc('id')->limit(10)->get();

        return view('user.vendor.automation', ['model' => \App\ModenaDisable::first(), 'alerts' => $alerts, 'feed' => $feed]);
    }

    public function qualification(Request $request, int $id)
    {
        abort_unless(isModuleEnabled('vendormanagement') && (auth('admin')->check() || Gate::any(['vendor-all-pages', 'enable-all'])), 403);
        abort_unless(Schema::hasTable('vendor_qualification_expiry'), 503);
        $vendor = Vendor::where('is_deleted', false)->findOrFail($id);
        abort_unless(app(VendorWorkflow::class)->allows($vendor, 'edit'), 403);
        $input = $request->validate([
            'kind' => 'required|in:'.implode(',', array_keys(self::QUALIFICATIONS)),
            'reference' => 'required|string|max:150',
            'expires_on' => 'required|date_format:Y-m-d',
        ]);
        DB::table('vendor_qualification_expiry')->updateOrInsert(
            ['vendor_id' => $id, 'kind' => $input['kind']],
            ['reference' => $input['reference'], 'expires_on' => $input['expires_on']]
        );
        return back()->with('msg', 'Qualification evidence updated.');
    }
}
