<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class OrganizationProfileController extends Controller
{
 public function __construct(){$this->middleware(['auth:admin','mfa']);}
 public function index(){return view('admin.organization-profile',['model'=>\App\ModenaDisable::first(),'ready'=>Schema::hasTable('governance_generation_profiles'),'profile'=>Schema::hasTable('governance_generation_profiles')?DB::table('governance_generation_profiles')->where('id',1)->first():null,'brand'=>app(\App\Services\ExportBranding::class)->resolve()]);}
 public function save(Request $request){
  abort_unless(Schema::hasTable('governance_generation_profiles'),503,'Run the standards governance migration first.');
  $data=$request->validate(['company_name'=>'required|string|max:255','scope'=>'required|string|max:6000','sites'=>'required|string|max:4000','processes'=>'required|string|max:10000','responsibilities'=>'required|string|max:10000']);
  DB::table('governance_generation_profiles')->updateOrInsert(['id'=>1],$data+['updated_at'=>now()]);
  return redirect()->route('admin.organization-profile')->with('message','Organization profile saved. Governance Hub will reuse it for future drafts. Existing documents were not changed.');
 }
}
