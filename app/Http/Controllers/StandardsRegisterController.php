<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\StandardsRegister;
use App\Services\StandardsCatalogue;
class StandardsRegisterController extends Controller
{
 public function __construct(){$this->middleware(['auth:admin','mfa']);}
 public function index()
 {
  $register = app(StandardsRegister::class);
  $catalogue = app(StandardsCatalogue::class);
  return view('admin.standards', [
   'frameworks' => $register->catalog(),
   'standardRows' => $catalogue->registerRows($register->all(), $catalogue->entries()),
   'ready' => $register->ready(),
   'catalogueSources' => $catalogue->sources(),
   'model' => \App\ModenaDisable::first(),
  ]);
 }

 public function importCatalogue(Request $request)
 {
  $catalogue = app(StandardsCatalogue::class)->entries();
  $selection = $request->validate([
   'catalogue_entry' => ['required', Rule::in(array_keys($catalogue))],
   'applicable' => 'required|boolean',
  ]);
  $name = $selection['catalogue_entry'];
  [, $code, $edition, , $source] = $catalogue[$name];

  return DB::transaction(function () use ($request, $selection, $name, $code, $edition, $source) {
   abort_unless(app(StandardsRegister::class)->ready(), 503, 'The Standards Register requires its governance migration.');
   if (DB::table('standard_profiles')->where('code', $code)->where('edition', $edition)->exists()) {
    throw \Illuminate\Validation\ValidationException::withMessages(['catalogue_entry' => 'This edition is already in the Standards Register.']);
   }
   $request->replace([
    'framework' => 'custom',
    'name' => $name,
    'code' => $code,
    'edition' => $edition,
    'applicable' => $selection['applicable'],
    'amendments' => 'Publisher reference: '.$source,
   ]);
   return $this->save($request);
  });
 }

 public function saveApplicability(Request $request)
 {
  $data = $request->validate([
   'changes' => 'required|array|min:1',
   'changes.*.id' => 'nullable|integer|distinct',
   'changes.*.catalogue_entry' => 'nullable|string|distinct',
   'changes.*.applicable' => 'required|boolean',
  ]);

  DB::transaction(function () use ($request, $data) {
   foreach ($data['changes'] as $change) {
    if (!empty($change['id']) && empty($change['catalogue_entry'])) {
     $this->updateApplicability($request->duplicate(null, $change));
    } elseif (empty($change['id']) && !empty($change['catalogue_entry']) && $change['applicable']) {
     $this->importCatalogue($request->duplicate(null, $change));
    } else {
     throw \Illuminate\Validation\ValidationException::withMessages(['changes' => 'An applicability change could not be matched to a standard.']);
    }
   }
  });

  return redirect()->route('admin.standards')->with('message', 'Applicability changes saved.');
 }

 public function updateApplicability(Request $request)
 {
  abort_unless(app(StandardsRegister::class)->ready(), 503);
  $data = $request->validate([
   'id' => 'required|integer|exists:standards,id',
   'applicable' => 'required|boolean',
  ]);
  DB::transaction(function () use ($data) {
   abort_unless(DB::table('standards')->where('id', $data['id'])->lockForUpdate()->first(), 404);
   DB::table('standard_profiles')->updateOrInsert(['standard_id' => $data['id']], [
    'applicable' => $data['applicable'],
    'updated_at' => now(),
   ]);
  });

  return redirect()->route('admin.standards')->with('message', 'Applicability updated.');
 }

 public function save(Request $request){
  abort_unless(app(StandardsRegister::class)->ready(),503,'Run the standards governance migration first.');
  $framework=$request->validate(['framework'=>['nullable',Rule::in(array_merge(['custom'],array_keys(app(StandardsRegister::class)->catalog())))]]);
  if(!empty($framework['framework'])&&$framework['framework']!=='custom'){$definition=app(StandardsRegister::class)->catalog()[$framework['framework']];$request->merge(['code'=>$definition['code'],'edition'=>$definition['edition']]);if(!$request->filled('id'))$request->merge(['name'=>$definition['name']]);}
  $d=$request->validate(['id'=>'nullable|integer|exists:standards,id','name'=>['required','string','max:255',Rule::unique('standards','name')->ignore($request->input('id'))],'code'=>'required|string|max:100','edition'=>'required|string|max:40','applicable'=>$request->filled('id')?'sometimes|boolean':'required|boolean','amendments'=>'nullable|string|max:3000','scope'=>'nullable|string|max:5000','sites'=>'nullable|string|max:3000','departments'=>'nullable|string|max:3000','clauses'=>'nullable|string|max:10000']);
  DB::transaction(function()use($d){$id=$d['id']??null;if($id){$row=DB::table('standards')->where('id',$id)->lockForUpdate()->first();abort_unless($row&&$row->name===$d['name'],422,'Existing standard names are retained for historical references. Add a new standard for a different name or edition.');$old=DB::table('standard_profiles')->where('standard_id',$id)->first();if($old&&($old->edition&&$old->edition!==$d['edition']||$old->code&&$old->code!==$d['code']))abort(422,'Create a separate standard row for a different code or edition.');}else{$id=DB::table('standards')->insertGetId(['name'=>$d['name'],'created_at'=>now(),'updated_at'=>now()]);}
   unset($d['id'],$d['name']);DB::table('standard_profiles')->updateOrInsert(['standard_id'=>$id],$d+['updated_at'=>now()]);
  });return redirect()->route('admin.standards')->with('message','Standards Register updated. Historical records and files were preserved.');
 }
}
