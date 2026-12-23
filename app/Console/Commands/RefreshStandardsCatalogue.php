<?php

namespace App\Console\Commands;

use App\Services\StandardsCatalogue;
use Illuminate\Console\Command;

class RefreshStandardsCatalogue extends Command
{
    protected $signature = 'standards:refresh';
    protected $description = 'Refresh the Standards Register catalogue from configured publisher feeds';

    public function handle(StandardsCatalogue $catalogue): int
    {
        $failed = false;
        foreach (config('standards_feeds', []) as $key => $source) {
            if (empty($source['url'])) {
                continue;
            }

            try {
                $count = $catalogue->refresh($key, $source);
                $this->info($source['label'].' refreshed ('.$count.' editions).');
            } catch (\Throwable $error) {
                $this->error($source['label'].' refresh failed. The last successful catalogue is still available.');
                $failed = true;
            }
        }

        return $failed ? 1 : 0;
    }
}
