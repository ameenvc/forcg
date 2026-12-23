<?php
namespace App\Services;
use App\Doctype;
use App\Masterdoc;
use Illuminate\Support\Facades\Validator;

class DocumentMasterRegister
{
    const FIELDS = ['type','level','department','status'];
    public function filters(array $input): array
    {
        return Validator::make($input, ['q'=>'nullable|string|max:190','rows'=>'nullable|in:10,25,50,100',
            'sort'=>'nullable|in:default,name,name_desc,reference,reference_desc,latest','document_type'=>'nullable|string|max:255',
            'document_type_id'=>'nullable|integer|min:1',
            'revision'=>'nullable|string|max:255','revision_date'=>'nullable|string|max:255',
            'type'=>'nullable|string|max:255','level'=>'nullable|string|max:255',
            'department'=>'nullable|string|max:255','status'=>'nullable|string|max:255'])->validate();
    }
    public function query(array $filters = [])
    {
        $query=Masterdoc::whereNotIn('status',['Removal Request Approved','Deleted']);
        if (!empty($filters['document_type_id'])) {
            $typeId = (int) $filters['document_type_id'];
            $typeName = Doctype::whereKey($typeId)->value('typename');
            $query->where(function ($query) use ($typeId, $typeName) {
                $query->where('doctype_id', $typeId);
                if (filled($typeName)) {
                    $query->orWhere(function ($legacy) use ($typeName) {
                        $legacy->whereNull('doctype_id')->where('type', $typeName);
                    });
                }
            });
        }
        if(!empty($filters['document_type']))$query->where('type',$filters['document_type']);
        foreach(self::FIELDS as $field)if(isset($filters[$field])&&$filters[$field]!=='')$query->where($field,$filters[$field]);
        foreach($this->revisionExpressions() as $field=>$expression)if(isset($filters[$field])&&$filters[$field]!=='')$query->whereRaw($expression.' = ?',[$filters[$field]]);
        if(trim($filters['q']??'')!==''){
            $text='%'.str_replace(['!','%','_'],['!!','!%','!_'],trim($filters['q'])).'%';
            $query->where(function($q)use($text){
                foreach(['docnumber','document','reason','type','level','department','status'] as $field)$q->orWhereRaw($field." LIKE ? ESCAPE '!'",[$text]);
                foreach($this->revisionExpressions() as $expression)$q->orWhereRaw($expression." LIKE ? ESCAPE '!'",[$text]);
                $q->orWhereHas('doctype',function($q)use($text){$q->whereRaw("typename LIKE ? ESCAPE '!'",[$text]);});
                $q->orWhereHas('departmentdetails',function($q)use($text){$q->whereRaw("departmentname LIKE ? ESCAPE '!'",[$text]);});
            });
        }
        switch($filters['sort']??'default'){
            case 'name':$query->orderBy('document');break;
            case 'reference':$query->orderBy('docnumber');break;
            case 'reference_desc':$query->orderByDesc('docnumber');break;
            case 'name_desc':$query->orderByDesc('document');break;
            case 'latest':$query->orderByDesc('id');break;
            default:$query->orderBy('level')->orderBy('type')->orderBy('docnumber');
        }
        return $query->orderBy('id');
    }
    public function facets(array $filters): array
    {
        $base=$this->query(array_intersect_key($filters,array_flip(['document_type', 'document_type_id'])))->reorder();$result=[];
        foreach(self::FIELDS as $field)$result[$field]=(clone $base)->whereNotNull($field)->where($field,'!=','')->distinct()->orderBy($field)->pluck($field)->all();
        foreach($this->revisionExpressions() as $field=>$expression)$result[$field]=(clone $base)->whereRaw($expression.' IS NOT NULL')->whereRaw($expression." <> ''")->selectRaw($expression.' AS filter_value')->distinct()->orderBy('filter_value')->pluck('filter_value')->all();
        return $result;
    }
    private function revisionExpressions(): array
    {
        return ['revision'=>"(CASE WHEN ch_approved = 'YES' THEN nrevnumber ELSE revnumber END)",'revision_date'=>"CAST((CASE WHEN ch_approved = 'YES' THEN nrevdate ELSE erevdate END) AS CHAR)"];
    }
}
