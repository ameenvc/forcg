<?php

namespace App\Services;

use Illuminate\Support\Facades\{Auth, DB, Schema};
class SidebarPreferences
{
    public function ready() : bool
    {
        return Schema::hasTable('sidebar_preferences');
    }
    private function actor() : array
    {
        return Auth::guard('admin')->check() ? ['actor_type' => 'admin', 'actor_id' => Auth::guard('admin')->id()] : ['actor_type' => 'user', 'actor_id' => Auth::id()];
    }
    public function keys() : array
    {
        $definitions=config('module_directory');
        if(!is_array($definitions)||!$definitions)$definitions=require config_path('module_directory.php');
        return array_values(array_unique(array_merge(array_keys($definitions), ['energyperformance', 'esg_scoring'])));
    }
    public function defaults() : array
    {
        return ['mode' => 'default', 'pins' => [], 'order' => [], 'usage' => []];
    }
    public function clean($value) : array
    {
        $value = is_array($value) ? $value : [];
        $known = $this->keys();
        $result = $this->defaults();
        if (in_array($value['mode'] ?? '', ['frequent', 'manual', 'default'], true)) {
            $result['mode'] = $value['mode'];
        }
        foreach (['pins', 'order'] as $field) {
            $result[$field] = array_values(array_unique(array_intersect(is_array($value[$field] ?? null) ? array_filter($value[$field], 'is_string') : [], $known)));
        }
        foreach ($known as $key) {
            $usage = $value['usage'][$key] ?? null;
            if (is_array($usage)) {
                $result['usage'][$key] = ['count' => max(0, min(1000000, (int) ($usage['count'] ?? 0))), 'last' => max(0, (int) ($usage['last'] ?? 0))];
            }
        }
        return $result;
    }
    public function read() : array
    {
        if (!$this->ready()) {
            return ['persistent' => false, 'version' => 0, 'state' => $this->defaults()];
        }
        $row = DB::table('sidebar_preferences')->where($this->actor())->first();
        return ['persistent' => true, 'version' => $row ? (int) $row->version : 0, 'state' => $row ? $this->clean(json_decode($row->preferences, true)) : $this->defaults()];
    }
    public function write(array $data, bool $visit = false) : array
    {
        abort_unless($this->ready(), 503, 'Sidebar sync requires the sidebar preferences migration. Your browser can retain your arrangement meanwhile.');
        return DB::transaction(function () use($data, $visit) {
            $actor = $this->actor();
            DB::table('sidebar_preferences')->insertOrIgnore($actor + ['preferences' => json_encode($this->defaults()), 'version' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('sidebar_preferences')->where($actor)->lockForUpdate()->first();
            $state = $this->clean(json_decode($row->preferences, true));
            if ($visit) {
                $key = $data['module'];
                $current = $state['usage'][$key] ?? ['count' => 0, 'last' => 0];
                $state['usage'][$key] = ['count' => min(1000000, $current['count'] + 1), 'last' => time()];
                $version = (int) $row->version;
            } else {
                abort_unless((int) $data['version'] === (int) $row->version, 409, 'Sidebar settings changed on another page. Reload before saving.');
                foreach (['mode', 'pins', 'order'] as $key) {
                    $state[$key] = $data[$key] ?? [];
                }
                $state = $this->clean($state);
                $version = $row->version + 1;
            }
            DB::table('sidebar_preferences')->where('id', $row->id)->update(['preferences' => json_encode($state), 'version' => $version, 'updated_at' => now()]);
            return ['persistent' => true, 'version' => $version, 'state' => $state];
        });
    }
}
