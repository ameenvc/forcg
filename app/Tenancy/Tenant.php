<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $table = 'saas_tenants';
    protected $guarded = ['id'];
    // $guarded = ['id'] keeps every other column mass assignable, including trial_ends_at; a $fillable list would silently block provisioning fields.
    protected $hidden = ['provisioning_token'];
    protected $casts = ['enabled_modules' => 'array', 'trial_ends_at' => 'date:Y-m-d'];

    public function getConnectionName()
    {
        return config('tenancy.central_connection');
    }

    public function scopeHostedLocally($query)
    {
        return $query->where(function ($q) {
            $q->where('hosting_node', config('tenancy.node_id'));
            if (config('tenancy.node_id') === 'local') {
                $q->orWhereNull('hosting_node');
            }
        });
    }

    public function hostingLabel()
    {
        $id = Hosting::nodeId($this);
        $nodes = Hosting::nodes();
        return isset($nodes[$id]) ? $nodes[$id]['region'] . ' · ' . $nodes[$id]['name'] : $id . ' (not configured)';
    }

    /** Optional trial end date as Y-m-d, or null. */
    public function trialEndsAt()
    {
        if (!$this->trial_ends_at) { return null; }
        return $this->trial_ends_at instanceof \DateTimeInterface ? $this->trial_ends_at->format('Y-m-d') : substr((string) $this->trial_ends_at, 0, 10);
    }

    public function trialExpired()
    {
        $end = $this->trialEndsAt();
        return $end !== null && $end < now()->format('Y-m-d');
    }

    /** Display text for a saved trial end date, e.g. "Trial · ends Jan 11, 2027" or "Trial expired · Dec 20, 2026". */
    public function trialLabel()
    {
        $end = $this->trialEndsAt();
        if ($end === null) { return null; }
        $date = \Carbon\Carbon::createFromFormat('Y-m-d', $end)->format('M j, Y');
        if ($this->trialExpired()) { return 'Trial expired · ' . $date; }
        return ($this->plan === 'trial' ? 'Trial · ends ' : 'Trial ends ') . $date;
    }

    public function url()
    {
        $port = parse_url(config('app.url'), PHP_URL_PORT);
        return config('tenancy.scheme') . '://' . config('tenancy.host_prefix')
            . $this->slug . '.' . config('tenancy.base_domain') . ($port ? ':' . $port : '');
    }
}
