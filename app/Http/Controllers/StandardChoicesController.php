<?php
namespace App\Http\Controllers;
use App\Services\StandardsRegister;
class StandardChoicesController extends Controller
{
 public function __construct(){$this->middleware(['auth:web,admin','mfa']);}
 public function index(){return response()->json(['standards'=>app(StandardsRegister::class)->choices()->map(function($s){$definition=app(StandardsRegister::class)->framework($s);return ['purpose'=>$definition['purpose']??null,'module_usage'=>$definition['module_usage']??[],'id'=>$s->id,'name'=>$s->name,'code'=>$s->code??null,'edition'=>$s->edition??null];})->values()])->header('Cache-Control','private, no-store');}
}
