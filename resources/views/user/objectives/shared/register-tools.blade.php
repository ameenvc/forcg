<div class="objective-register-toolbar">
 <label class="objective-register-search" for="objective-register-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search objectives</span><input type="search" class="form-control" id="objective-register-search" placeholder="Search objectives, IDs, departments, or owners…"></label>
 <div class="objective-register-tools">
 @if(collect($filters??[])->except(['period'])->filter(function($value){return $value!==null&&$value!=='';})->isNotEmpty())<a class="btn objective-secondary" data-objective-clear href="{{ route('objectives.portfolio') }}">Clear filters</a>@endif
  @if(array_filter(array_intersect_key($filters ?? [], array_flip(['department','owner','year','metric','strategy']))))
    <a class="btn objective-secondary" href="{{ route('objectives.portfolio', array_intersect_key($filters, array_flip(['period','series','division','area','cycle_start_year']))) }}">Clear filters</a>
  @endif
  <button type="button" class="btn objective-ai-trigger" data-toggle="modal" data-target="#objective-ai-modal"><i class="fa fa-magic" aria-hidden="true"></i>AI review</button>
  <div class="dropdown"><button type="button" class="btn objective-secondary dropdown-toggle" id="objective-columns-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Columns</button><div class="dropdown-menu dropdown-menu-right module-column-choices" aria-labelledby="objective-columns-toggle">@foreach(['Objective ID','Objective','Department','Owner','Target','Actual','Reporting period','Status','Due date'] as $index=>$label)<label><input type="checkbox" data-objective-column="{{ $index }}" checked> {{ $label }}</label>@endforeach</div></div>
  <div class="dropdown"><button type="button" class="btn objective-secondary dropdown-toggle" id="objective-export-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-download" aria-hidden="true"></i>Export</button><div class="dropdown-menu dropdown-menu-right" aria-labelledby="objective-export-toggle"><button type="button" class="dropdown-item" data-objective-register-export="excel">Excel</button><button type="button" class="dropdown-item" data-objective-register-export="csv">CSV spreadsheet</button><button type="button" class="dropdown-item" onclick="window.print()">Print / save PDF</button></div></div>
 </div>
</div>
