<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ContextCrs extends Model
{

    protected $table = 'context_crs';
    protected $fillable = [
      'count',
      'crid',
      'title',
      'category',
      'scope',
      'reason',
      'file',
      'benefits',
      'impacts',
      'risk_identified',
      'initiator',
      'department',
      'changing_product',
      'actions',
      'priority',
      'severities_id',
      'rev_authority',
      'appr_authority',
      'status',
      'remarks',
      'proposal',
      'higherremarks',
      'higherproposal',
      'created_at',
      'updated_at',
      'reviewed_at',
      'closed_by',
      'reviewed_by',
      'approved_by',
      'postedby'
    ];
    public static function insertWithReference(array $data): int
    {
        return DB::transaction(function () use ($data) {
            // Serialize reference allocation for Context and corrective-action entry points.
            DB::table('modenadisable')->lockForUpdate()->first();
            $prefix = 'MOC-'.now()->format('Ymd').'-';
            $sequence = static::where('crid', 'like', $prefix.'%')->lockForUpdate()->pluck('crid')
                ->map(function ($reference) use ($prefix) {
                    return (int) substr($reference, strlen($prefix));
                })->max();
            $data['crid'] = $prefix.str_pad((int) $sequence + 1, 4, '0', STR_PAD_LEFT);
            if (array_key_exists('category', $data)) {
                $previous = static::where('category', $data['category'])->orderByDesc('id')->first();
                $data['count'] = (int) ($previous->count ?? 0) + 1;
            }

            return DB::table('context_crs')->insertGetId($data);
        }, 3);
    }

    public function severity()
    {
        return $this->belongsTo('App\ContextCrsSeverity' , 'severities_id', 'id');
    }
    public function initiatorBy(){
      return $this->belongsTo('App\User','initiator');
    }

    public function departmentDetails(){
      return $this->belongsTo('App\Departments','department');
    }

    public function priorityDetails(){
      return $this->belongsTo('App\Priority','priority');
    }

    public function reviewedBy(){
      return $this->belongsTo('App\User','reviewed_by');
    }

    public function approvedBy(){
      return $this->belongsTo('App\User','approved_by');
    }

    public function approver(){
      return $this->belongsTo('App\User','appr_authority');
    }

    public function reviewer(){
      return $this->belongsTo('App\User','rev_authority');
    }

    public function closedBy(){
      return $this->belongsTo('App\User','closed_by');
    }

    public function postedByDetails(){
      return $this->belongsTo('App\User','postedby','employeeid');
    }

    public function correctiveDetails(){
      return $this->hasOne('App\Corrective','moc_id','id');
    }
}
