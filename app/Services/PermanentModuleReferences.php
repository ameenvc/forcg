<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Company-database sequences; never derived from mutable department or owner fields. */
class PermanentModuleReferences
{
    const TYPES=['risk'=>['risks','Rid','grp_id','RSK'],'mitigation'=>['mitigations','id','action_id','ACT'],'objective'=>['objectives','Oid','objective_id','OBJ']];
    private const WORKFLOW_TYPES = [
        'opportunity' => ['opportunity', 'id', 'dep_id', 'OPP'],
        'corrective' => ['corrective', 'id', 'issueid', 'CA'],
        'complaint' => ['complaint', 'id', 'trackno', 'CMP'],
    ];

    public function ready(string $module): bool {
        if(!isset(self::TYPES[$module])||!Schema::hasTable('module_reference_sequences'))return false;
        $meta=self::TYPES[$module];
        return Schema::hasColumn($meta[0],'legacy_reference')&&($module!=='objective'||Schema::hasColumn('objectives','objective_reference'))&&(bool)DB::table('module_reference_sequences')->where('module',$module)->value('ready');
    }
    public function next(string $module): array {
        $type = self::TYPES[$module] ?? self::WORKFLOW_TYPES[$module] ?? null;
        if (!$type) throw new \InvalidArgumentException('Unknown reference module.');

        return DB::transaction(function()use($module, $type){
            $row=DB::table('module_reference_sequences')->where('module',$module)->lockForUpdate()->first();
            if(!$row)throw new \RuntimeException('Reference sequence is not initialized.');
            $number=(int)$row->last_number+1;
            DB::table('module_reference_sequences')->where('module',$module)->update(['last_number'=>$number]);
            return [$number,$type[3].'-'.str_pad((string)$number,6,'0',STR_PAD_LEFT)];
        });
    }
    public function initializeWorkflowSequences(): void
    {
        foreach (self::WORKFLOW_TYPES as $module => [$table, $key, $field, $prefix]) {
            if (!Schema::hasTable($table)) continue;

            DB::transaction(function () use ($module, $table, $key, $field, $prefix) {
                DB::table('module_reference_sequences')->insertOrIgnore([
                    'module' => $module, 'last_number' => 0, 'ready' => false,
                ]);
                $sequence = DB::table('module_reference_sequences')->where('module', $module)->lockForUpdate()->first();
                if ($sequence->ready) return;

                $records = DB::table($table);
                $last = max((int) $sequence->last_number, (int) $records->max($key));
                $pattern = '/^'.preg_quote($prefix, '/').'-([0-9]{6,})$/i';
                $records->where($field, 'like', $prefix.'-%')
                    ->select([$key, $field])
                    ->chunkById(500, function ($rows) use ($field, $pattern, &$last) {
                        foreach ($rows as $row) {
                            if (preg_match($pattern, (string) $row->{$field}, $matches)) {
                                $last = max($last, (int) $matches[1]);
                            }
                        }
                    }, $key);
                DB::table('module_reference_sequences')->where('module', $module)
                    ->update(['last_number' => $last, 'ready' => true]);
            });
        }
    }

    public function backfillWorkflowReferences(): void
    {
        foreach (self::WORKFLOW_TYPES as $module => [$table, $key, $field, $prefix]) {
            if (!Schema::hasTable($table)) continue;

            DB::transaction(function () use ($module, $table, $key, $field, $prefix) {
                $sequence = DB::table('module_reference_sequences')
                    ->where('module', $module)->lockForUpdate()->first();
                if (!$sequence || !$sequence->ready) {
                    throw new \RuntimeException('Reference sequence is not initialized for '.$module.'.');
                }

                $records = DB::table($table)->select([$key, $field, 'legacy_reference']);
                $last = max((int) $sequence->last_number, (int) DB::table($table)->max($key));
                $reserved = [];
                $pattern = '/^'.preg_quote($prefix, '/').'-([0-9]{6,})$/i';
                $records->chunkById(500, function ($rows) use ($field, $pattern, &$last, &$reserved) {
                    foreach ($rows as $row) {
                        if (preg_match($pattern, (string) $row->{$field}, $matches)) {
                            $number = (int) $matches[1];
                            $reserved[$number] = true;
                            $last = max($last, $number);
                        }
                    }
                }, $key);

                $records->chunkById(500, function ($rows) use ($table, $key, $field, $prefix, $pattern, &$last, &$reserved) {
                    foreach ($rows as $row) {
                        if (preg_match($pattern, (string) $row->{$field})) continue;

                        $number = (int) $row->{$key};
                        if ($number <= 0 || isset($reserved[$number])) $number = ++$last;
                        $reserved[$number] = true;
                        DB::table($table)->where($key, $row->{$key})->update([
                            $field => $prefix.'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT),
                            'legacy_reference' => $row->legacy_reference ?? $row->{$field},
                        ]);
                    }
                }, $key);

                DB::table('module_reference_sequences')->where('module', $module)->update(['last_number' => $last]);
            });
        }
    }

    public function base($reference): ?string { return preg_match('/^(OBJ-\d{6,})(?:\s*\/\s*\d{4})?$/',(string)$reference,$m)?$m[1]:null; }
    public function objective($year=null,$sourceId=null): array {
        $base=$sourceId?DB::table('objectives')->where('Oid',$sourceId)->lockForUpdate()->value('objective_reference'):null;
        if($sourceId&&!$base)throw ValidationException::withMessages(['id'=>'The source objective has no permanent reference yet. Complete reference setup before repeating it.']);
        if($base)$number=(int)substr($base,4);else [$number,$base]=$this->next('objective');
        return [$number,$base.($year!==null?' / '.(int)$year:'')];
    }
    public function cycleReference($record,$year): string { return $record->objective_reference.($year!==null?' / '.(int)$year:''); }
    public function validateSeriesChange($record,array $values): void {
        if(!$this->ready('objective')||$values['series_action']==='keep')return;
        if($values['series_action']==='independent')throw ValidationException::withMessages(['series_action'=>'Use Add objective for an independent objective with a new permanent reference.']);
        $target=DB::table('objectives')->where('Oid',$values['series_parent_id'])->first();
        if(!$target||$target->objective_reference!==$record->objective_reference)throw ValidationException::withMessages(['series_parent_id'=>'These objectives have different permanent references. Use Repeat on the existing objective to create another cycle.']);
    }
    public function backfill(): void {
        foreach(self::TYPES as $module=>$meta){
            [$table,$pk,$field,$prefix]=$meta;if(!Schema::hasTable($table))continue;
            DB::table('module_reference_sequences')->insertOrIgnore(['module'=>$module,'last_number'=>0,'ready'=>false]);
            if($module==='objective'){$this->backfillObjectives();continue;}
            DB::table($table)->select([$pk,$field])->orderBy($pk)->chunkById(100,function($rows)use($module,$field,$prefix){foreach($rows as $row)if(preg_match('/^'.$prefix.'-\d{6,}$/',(string)$row->$field))$this->raiseSequence($module,(int)substr($row->$field,4));},$pk);
            $seen=[];
            DB::table($table)->select([$pk,$field,'legacy_reference'])->orderBy($pk)->chunkById(100,function($rows)use($module,$table,$pk,$field,$prefix,&$seen){foreach($rows as $row){
                if(preg_match('/^'.$prefix.'-\d{6,}$/',(string)$row->$field)&&!isset($seen[$row->$field])){$seen[$row->$field]=true;continue;}
                [, $reference]=$this->next($module);
                DB::table($table)->where($pk,$row->$pk)->update(['legacy_reference'=>$row->legacy_reference??$row->$field,$field=>$reference]);
            }},$pk);
            DB::table('module_reference_sequences')->where('module',$module)->update(['ready'=>true]);
        }
        $this->refreshLinkedLabels();
        // Derived register data must be rebuilt after renumbering; source records remain authoritative.
        if(Schema::hasTable('module_register_builds'))DB::table('module_register_builds')->whereIn('module',['risk','objectives'])->delete();
    }
    private function refreshLinkedLabels(): void {
        if(!Schema::hasColumn('mitigations','link_other_risk')||!Schema::hasColumn('risks','riskname'))return;
        DB::table('mitigations')->select(['id','link_other_risk'])->orderBy('id')->chunkById(100,function($rows){
            $ids=[];foreach($rows as $row){$links=json_decode($row->link_other_risk?:'[]',true);if(is_array($links))$ids=array_merge($ids,array_keys($links));}
            $ids=array_values(array_filter(array_unique($ids),'is_numeric'));$risks=DB::table('risks')->whereIn('Rid',$ids)->get(['Rid','grp_id','riskname'])->keyBy('Rid');
            foreach($rows as $row){$links=json_decode($row->link_other_risk?:'[]',true);if(!is_array($links)||!$links)continue;$updated=$links;foreach($links as $id=>$label)if($risks->has($id)){$risk=$risks->get($id);$updated[$id]=$risk->riskname.'-'.$risk->grp_id;}if($updated!==$links)DB::table('mitigations')->where('id',$row->id)->update(['link_other_risk'=>json_encode($updated)]);}
        });
    }
    private function raiseSequence($module,$number): void {DB::table('module_reference_sequences')->where('module',$module)->where('last_number','<',$number)->update(['last_number'=>$number]);}
    private function backfillObjectives(): void {
        $fields=array_intersect(['Oid','objective_id','legacy_reference','objective_reference','parents_id','objective_series_key','objective_cycle_year'],Schema::getColumnListing('objectives'));$records=DB::table('objectives')->orderBy('Oid')->get($fields)->keyBy('Oid');$familyKeys=[];$bases=[];$owners=[];$seriesKeys=[];$annualSlots=[];$hasSeries=in_array('objective_series_key',$fields,true);
        // Parent links preserve recurrence even if older records have no explicit series UUID.
        foreach($records as $record){$node=$record;$seen=[];$key=null;
            while($node){if(isset($seen[$node->Oid])){ $key='cycle:'.min(array_keys($seen));break; }$seen[$node->Oid]=true;
                if(!empty($node->objective_series_key)){$key='series:'.$node->objective_series_key;break;}
                if(empty($node->parents_id)||!$records->has($node->parents_id)){$key='root:'.$node->Oid;break;}$node=$records->get($node->parents_id);
            }
            $familyKeys[$record->Oid]=$key;
            $candidate=$record->objective_reference?:$this->base($record->objective_id);
            if($candidate){$this->raiseSequence('objective',(int)substr($candidate,4));if(!isset($bases[$key])&&!isset($owners[$candidate])){$bases[$key]=$candidate;$owners[$candidate]=$key;}}
            if($hasSeries&&!isset($seriesKeys[$key]))$seriesKeys[$key]=strpos($key,'series:')===0?substr($key,7):(string)\Illuminate\Support\Str::uuid();
        }
        foreach($records as $record){$key=$familyKeys[$record->Oid];if(!isset($bases[$key]))[, $bases[$key]]=$this->next('objective');$base=$bases[$key];
            $year=$record->objective_cycle_year??null;$year=is_numeric($year)&&(int)$year>=1900&&(int)$year<=9998?(int)$year:null;if($year!==null){$slot=$key.':'.$year;if(isset($annualSlots[$slot]))throw new \RuntimeException('Duplicate annual objective cycle in linked records '.$annualSlots[$slot].' and '.$record->Oid.'. Review series relationships before assigning permanent references.');$annualSlots[$slot]=$record->Oid;}$reference=$base.($year!==null?' / '.(int)$year:'');
            $updates=['objective_reference'=>$base,'objective_id'=>$reference];if(isset($seriesKeys[$key]))$updates['objective_series_key']=$seriesKeys[$key];
            if(empty($record->legacy_reference)&&$record->objective_id!==$reference)$updates['legacy_reference']=$record->objective_id;
            DB::table('objectives')->where('Oid',$record->Oid)->update($updates);
        }
        DB::table('module_reference_sequences')->where('module','objective')->update(['ready'=>true]);
    }
}
