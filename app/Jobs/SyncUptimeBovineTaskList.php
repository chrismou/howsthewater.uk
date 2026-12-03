<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;

/**
 * Sends UptimeBovine the scheduled task list after a deploy, so tasks added, changed or taken out show there before
 * their next run. A few seconds at most; the command logs any failure and the next deploy sends it again.
 */
class SyncUptimeBovineTaskList implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function handle(): void
    {
        Artisan::call('uptimebovine:sync');
    }
}
