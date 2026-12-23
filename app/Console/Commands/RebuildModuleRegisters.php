<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\ModuleRegisterIndex;
class RebuildModuleRegisters extends Command
{
 protected $signature='modules:rebuild-registers {--module=all}';
 protected $description='Rebuild bounded, server-searchable risk and objective register projections.';
 public function handle(ModuleRegisterIndex $index){if(!$index->installed()){$this->error('Run the register index migration first.');return 1;}$module=$this->option('module');if(!in_array($module,['all','risk','objectives'])){$this->error('Choose all, risk or objectives.');return 1;}foreach($module==='all'?['risk','objectives']:[$module] as $m){if(!\Illuminate\Support\Facades\Schema::hasTable($m==='risk'?'risks':'objectives')){$this->warn($m.': source table is not installed; skipped.');continue;}$count=0;$index->rebuild($m,function($n)use(&$count){$count+=$n;});$this->info($m.': '.$count.' records indexed.');}return 0;}
}
