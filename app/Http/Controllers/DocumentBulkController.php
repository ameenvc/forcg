<?php
namespace App\Http\Controllers;
use App\Masterdoc;
use App\Services\DocumentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class DocumentBulkController extends Controller
{
 public function __construct(){
  $this->middleware(['auth:web,admin','mfa']);
  $this->middleware(function($request,$next){$access=app(DocumentWorkspace::class);abort_unless($access->canAccess($request->user())&&$access->canDelete($request->user()),403,'Document delete permission is required.');return $next($request);});
 }
 private function actor(Request $request):string{return (Auth::guard('admin')->check()?'admin:':'user:').$request->user()->getAuthIdentifier();}
 private function digest($records):string{return hash('sha256',json_encode($records->map(function($record){return $record->getAttributes();})->all()));}
 public function prepare(Request $request){
  $data=$request->validate(['ids'=>'required|array|min:1|max:100','ids.*'=>'required|integer|distinct|exists:masterdocs,id']);
  $records=Masterdoc::whereIn('id',$data['ids'])->where('status','!=','Deleted')->orderBy('id')->get();abort_unless($records->count()===count($data['ids']),409,'A selected document is no longer available. Refresh the master list.');
  $token=Str::random(48);$phrase='DELETE '.$records->count().' '.($records->count()===1?'DOCUMENT':'DOCUMENTS');
  $request->session()->put('document_bulk_delete',['token'=>$token,'actor'=>$this->actor($request),'ids'=>$records->pluck('id')->all(),'digest'=>$this->digest($records),'phrase'=>$phrase,'expires'=>time()+900]);
  return response()->json(['token'=>$token,'phrase'=>$phrase,'records'=>$records->map(function($record){return ['id'=>$record->id,'reference'=>$record->docnumber,'name'=>$record->document];})->all()])->header('Cache-Control','private, no-store');
 }
 public function delete(Request $request){
  $data=$request->validate(['token'=>'required|string','confirmation'=>'required|string']);$challenge=$request->session()->get('document_bulk_delete');
  abort_unless($challenge&&hash_equals($challenge['token'],$data['token'])&&$challenge['actor']===$this->actor($request)&&$challenge['expires']>=time(),409,'Deletion confirmation has expired. Review the selection again.');
  abort_unless(hash_equals($challenge['phrase'],$data['confirmation']),422,'Type the confirmation exactly as shown.');
  DB::transaction(function()use($challenge,$request){
   $records=Masterdoc::whereIn('id',$challenge['ids'])->orderBy('id')->lockForUpdate()->get();abort_unless($records->count()===count($challenge['ids'])&&hash_equals($challenge['digest'],$this->digest($records)),409,'A selected document changed after confirmation. Refresh and review the selection again.');
   Masterdoc::whereIn('id',$challenge['ids'])->update(['status'=>'Deleted','updated_at'=>now()]);
   DB::table('viewactivity')->insert(['name'=>$request->user()->name,'email'=>$request->user()->email,'date'=>now()->format('Y-m-d'),'time'=>now()->format('H:i:s'),'activity'=>'Removed master documents from active register; files and history retained: '.implode(', ',$records->pluck('docnumber')->all()),'type'=>Auth::guard('admin')->check()?'admin':'user','created_at'=>now(),'updated_at'=>now()]);
  });
  $request->session()->forget('document_bulk_delete');$request->session()->flash('msg','Selected documents removed from the active master list. Files and history have been retained.');return response()->json(['redirect'=>route('doc.home')]);
 }
}
