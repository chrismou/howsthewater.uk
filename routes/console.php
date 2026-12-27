<?php

use Illuminate\Support\Facades\Schedule;

// Each task reports its runs to UptimeBovine under the name given (`ScheduledTaskReporter`), while a key is set.

// Weekly re-checks sit off the minutes their frequent runs use, since the overlap lock is per command string. Locks
// expire after 30 minutes (an hour for the hourly run), so a killed run cannot stop a feed for the default 24 hours.
Schedule::command('ingest:overflows')->everyFifteenMinutes()->withoutOverlapping(30)->reportToUptimeBovine('ingest:overflows');
Schedule::command('ingest:gauges')->everyFifteenMinutes()->withoutOverlapping(30)->reportToUptimeBovine('ingest:gauges');
Schedule::command('ingest:gauges --stations')->weeklyOn(1, '03:05')->reportToUptimeBovine('ingest:gauges-stations');
Schedule::command('rivers:positions')->dailyAt('03:30')->reportToUptimeBovine('rivers:positions');
Schedule::command('ingest:rainfall')->everyFifteenMinutes()->withoutOverlapping(30)->reportToUptimeBovine('ingest:rainfall');
Schedule::command('ingest:rainfall --stations')->weeklyOn(1, '03:20')->reportToUptimeBovine('ingest:rainfall-stations');
// Three minutes before each quarter hour (12, 27, 42, 57), so it starts on time in its own scheduler pass rather
// than waiting behind the ingests, and the quarter hour's regions:refresh still picks up what it changed.
Schedule::command('ingest:floods')->cron('12-59/15 * * * *')->withoutOverlapping(30)->reportToUptimeBovine('ingest:floods');
Schedule::command('ingest:floods --areas')->weeklyOn(1, '03:50')->reportToUptimeBovine('ingest:floods-areas');
// Off the quarter hour, so it starts on time in its own scheduler pass rather than waiting behind the ingests.
Schedule::command('ingest:bathing-waters')->hourlyAt(5)->withoutOverlapping(60)->reportToUptimeBovine('ingest:bathing-waters');
Schedule::command('ingest:bathing-waters --history')->weeklyOn(1, '04:20')->reportToUptimeBovine('ingest:bathing-waters-history');
// Every three hours, off the quarter hours the other ingests use. A run reads about 600 forecasts in paced batches
// and can take ten minutes when Open-Meteo is slow.
Schedule::command('ingest:weather')->cron('7 */3 * * *')->withoutOverlapping(60)->reportToUptimeBovine('ingest:weather');
// Share cards are queued after each deploy; this hourly pass catches what changed since (a name, a river's spots, an
// overflow's returns). The queue worker draws only the cards that changed.
Schedule::command('share-images:generate --queue')->hourlyAt(40)->reportToUptimeBovine('share-images:queue');
// The annual returns come out once a year (spring), so a monthly read picks up a new year and any corrections.
Schedule::command('ingest:overflow-annual-returns')->monthlyOn(2, '05:10')->reportToUptimeBovine('ingest:overflow-annual-returns');
// The companies publish past spills monthly or yearly, so a daily read picks up new months within a day; a run that
// finds nothing changed exits after a few requests. The first import is several million spills, so it runs in the
// background rather than on deploy.
Schedule::command('ingest:overflow-spill-logs')->dailyAt('05:25')->withoutOverlapping(60)->runInBackground()->reportToUptimeBovine('ingest:overflow-spill-logs');
// Natural Resources Wales asks that its data is not kept over a year.
Schedule::command('nrw:prune')->dailyAt('04:40')->reportToUptimeBovine('nrw:prune');
// Failed jobs can hold a contact form message (encrypted), which the privacy page says is deleted after 30 days.
Schedule::command('queue:prune-failed --hours=720')->dailyAt('04:50')->reportToUptimeBovine('queue:prune-failed');
// Every minute, so its one read per turn keeps an even pace; most runs find it is not yet due and exit.
Schedule::command('ingest:sepa-bathing-samples')->everyMinute()->withoutOverlapping(5)->reportToUptimeBovine('ingest:sepa-bathing-samples');

// Last, so it runs after the quarter hour's ingests in the same scheduler pass (due tasks run one after another, in
// the order registered here): one rebuild of whatever they marked changed, instead of one per ingest.
Schedule::command('regions:refresh')->everyFifteenMinutes()->withoutOverlapping(30)->reportToUptimeBovine('regions:refresh');
