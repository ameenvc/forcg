<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
class ObjectiveUnit
{
 public function fromRequest($request): string{
  $raw=$request->input('unit');
  if(!is_string($raw)&&!is_int($raw))throw ValidationException::withMessages(['unit'=>'Choose a measurement unit.']);
  $unit=trim((string)$raw);
  if($unit==='2')return '%';
  if($unit==='3')return 'No sign';
  if($unit==='4'){
   $custom=$request->input('otherunit');
   if(!is_string($custom))throw ValidationException::withMessages(['otherunit'=>'Enter a custom measurement unit.']);
   $unit=trim($custom);
  }
  if($unit===''||in_array($unit,['0','none'],true)||mb_strlen($unit)>75)throw ValidationException::withMessages(['unit'=>'Choose a measurement unit or enter a custom unit.']);
  return $unit;
 }
}
