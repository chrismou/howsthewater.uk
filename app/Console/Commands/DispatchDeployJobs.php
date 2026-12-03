<?php

namespace App\Console\Commands;

use App\Jobs\ImportAnnualReturnsIfOutdated;
use App\Jobs\PositionRivers;
use App\Jobs\QueueShareCards;
use App\Jobs\SyncUptimeBovineTaskList;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

class DispatchDeployJobs extends Command
{
    protected $signature = 'deploy:dispatch-jobs';

    protected $description = 'Queue the work a deploy leaves to the background: centrelines and positions, then share cards, the annual returns if outdated, and the scheduled task list for UptimeBovine';

    public function handle(): int
    {
        // Cards come after positions, as a newly fetched centreline changes its river's card.
        Bus::chain([new PositionRivers(), new QueueShareCards()])->dispatch();
        ImportAnnualReturnsIfOutdated::dispatch();
        SyncUptimeBovineTaskList::dispatch();

        $this->info('Queued river positions, share cards, the annual returns check and the UptimeBovine task list.');

        return self::SUCCESS;
    }
}
