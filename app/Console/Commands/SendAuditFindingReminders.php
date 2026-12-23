<?php
namespace App\Console\Commands;

use App\Services\AuditFindingReminders;
use Illuminate\Console\Command;

class SendAuditFindingReminders extends Command
{
    protected $signature = 'audit:send-finding-reminders';
    protected $description = 'Process eligible audit finding reminders outside interactive register requests';

    public function handle(AuditFindingReminders $reminders)
    {
        $reminders->process();
        $this->info('Audit finding reminder processing completed.');
        return 0;
    }
}
