<?php

namespace App\Console\Commands;

use App\Actions\UptimeBovine\SyncScheduledTaskList;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SyncUptimeBovineTasks extends Command
{
    protected $signature = 'uptimebovine:sync';

    protected $description = 'Send UptimeBovine the list of scheduled tasks that report to it, with their schedules';

    /**
     * A failure is logged at error (so Rollbar sees it) but never fails the command, which runs after each deploy:
     * the tasks still report their runs, and the next deploy sends the list again.
     */
    public function handle(SyncScheduledTaskList $sync): int
    {
        try {
            $counts = $sync->handle();
        } catch (RuntimeException $exception) {
            Log::error('UptimeBovine task list not sent', ['reason' => $exception->getMessage()]);
            $this->warn($exception->getMessage());

            return self::SUCCESS;
        }

        if ($counts === null) {
            $this->info('Nothing was sent: UptimeBovine is only told of tasks in production, with UPTIMEBOVINE_KEY set.');

            return self::SUCCESS;
        }

        $this->info(rtrim('Sent UptimeBovine the scheduled task list. '.collect($counts)
            ->map(fn (int $count, string $label) => "{$count} {$label}")
            ->implode(', ')));

        return self::SUCCESS;
    }
}
