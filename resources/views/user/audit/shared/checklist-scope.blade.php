@php
 $scopeDepartment=$checklist->departmentdetails??$checklist->divisiondetails->department??$checklist->areadetails->division->department??null;
 $scopeLabel=$checklist->areadetails->name??$checklist->divisiondetails->name??$scopeDepartment->departmentname??'Scope not recorded';
 $scopeLevel=$checklist->area_id?'Area':($checklist->division_id?'Division':'Department');
@endphp
<strong>{{ $scopeLabel }}</strong><small>{{ $scopeLevel }}@if(($scopeDepartment->departmentname??null)&&$scopeLabel!==$scopeDepartment->departmentname) · {{ $scopeDepartment->departmentname }}@endif</small>
