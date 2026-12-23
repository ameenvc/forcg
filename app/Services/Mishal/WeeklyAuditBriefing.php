<?php

namespace App\Services\Mishal;

use App\Services\MyBoard\MyBoardService;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WeeklyAuditBriefing
{
    const DAYS = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'];

    public function schema($tool): array
    {
        return [ActionFields::field('weekday','Day of the week','select',ActionFields::options(self::DAYS))];
    }

    public function seed($tool,$message,array $fields,array $schema): array
    {
        foreach (self::DAYS as $day => $label) {
            if (preg_match('/\b'.$label.'\b/i', $message)) $fields['weekday'] = (string) $day;
        }

        return $fields;
    }

    public function prepare($tool,array $fields): array
    {
        abort_unless(Schema::hasTable('mishal_weekly_briefings'),503,'Weekly briefings need the latest database migration.');
        $fields = ActionFields::validate($fields,$this->schema($tool),true);
        return ['data'=>$fields,'summary'=>[['label'=>'Schedule','value'=>'Every '.self::DAYS[$fields['weekday']].' at 08:00 company time']],
            'record_count'=>1,'notices'=>['Shows overdue audit finding assignments in My Work. This replaces your previous weekly audit briefing schedule, if any.']];
    }

    public function execute($tool,array $prepared,$runId): array
    {
        DB::table('mishal_weekly_briefings')->updateOrInsert(['user_id'=>Auth::id()],
            ['weekday'=>$prepared['data']['weekday'],'last_run'=>null,'match_count'=>null,'record_keys'=>null]);
        return ['message'=>'Weekly audit briefing scheduled in My Work.',
            'records'=>[['reference'=>'Open My Work','url'=>route('user.my-board')]]];
    }

    private function enabled(): bool
    {
        return config('mishal.enabled',true) && Schema::hasTable('mishal_weekly_briefings')
            && Schema::hasTable('modenadisable') && (int) DB::table('modenadisable')->value('auditmanagement') === 1;
    }

    public function run(): void
    {
        if (!$this->enabled()) return;
        $date = now()->toDateString();
        DB::table('mishal_weekly_briefings')->where('weekday',now()->dayOfWeekIso)->orderBy('user_id')->chunkById(50,
            function ($schedules) use ($date) {
                foreach ($schedules as $schedule) {
                    if ($schedule->last_run === $date) continue;
                    $user = User::where('approved',true)->where('is_email_verified',true)->find($schedule->user_id);
                    if (!$user) continue;
                    $board = app(MyBoardService::class)->snapshot($user,['auditmanagement']);
                    $matches = array_values(array_filter($board['tasks'],function ($task) {
                        return $task['overdue'] && strpos($task['key'],'audit_findings:') === 0;
                    }));
                    DB::table('mishal_weekly_briefings')->where('user_id',$schedule->user_id)->where('weekday',$schedule->weekday)
                        ->update(['last_run'=>$date,'match_count'=>count($matches),'record_keys'=>json_encode(array_column(array_slice($matches,0,8),'key'))]);
                }
            },'user_id');
    }

    public function forBoard(User $user,array $tasks): ?array
    {
        if (!$this->enabled()) return null;
        $schedule = DB::table('mishal_weekly_briefings')->where('user_id',$user->id)->first();
        if (!$schedule) return null;
        $keys = json_decode($schedule->record_keys ?? '[]',true) ?: [];
        $records = array_values(array_filter($tasks,function ($task) use ($keys) {
            return in_array($task['key'],$keys,true);
        }));
        return ['day'=>self::DAYS[$schedule->weekday],'last_run'=>$schedule->last_run,'match_count'=>$schedule->match_count,'records'=>$records];
    }
}
