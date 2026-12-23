<?php
namespace App\Http\Controllers;
use App\Services\Mishal\ActionService;
use Illuminate\Http\Request;
class MishalActionController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa','throttle:30,1']);}
 private function response($data){abort_unless(config('mishal.enabled',true),404);return response()->json(['action'=>$data])->header('Cache-Control','private, no-store');}
 public function store(Request $request,ActionService $service){abort_unless(config('mishal.enabled',true),404);$data=$request->validate(['tool'=>'required|string|max:60']);return $this->response($service->start($data['tool']));}
 public function show($id,ActionService $service){abort_unless(config('mishal.enabled',true),404);return $this->response($service->show($id));}
 public function update($id,Request $request,ActionService $service){abort_unless(config('mishal.enabled',true),404);$data=$request->validate(['version'=>'required|integer|min:1','fields'=>'required|array|max:40']);return $this->response($service->update($id,$data['version'],$data['fields']));}
 public function confirm($id,Request $request,ActionService $service){abort_unless(config('mishal.enabled',true),404);$data=$request->validate(['version'=>'required|integer|min:1']);return $this->response($service->confirm($id,$data['version']));}
 public function cancel($id,Request $request,ActionService $service){abort_unless(config('mishal.enabled',true),404);$data=$request->validate(['version'=>'required|integer|min:1']);return $this->response($service->cancel($id,$data['version']));}
}
