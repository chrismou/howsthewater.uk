<?php

use Illuminate\Support\Facades\Schedule;

// Each task reports its runs to UptimeBovine under the name given (`ScheduledTaskReporter`), while a key is set.

// Due tasks run one after another in a scheduler pass, so one waits for those above it that share its minute and is
// reported as missed if they are slow. Each quarter-hourly task therefore has a minute of its own (overflows at 0,
// gauges at 1, rainfall at 3, floods at 6, regions:refresh at 9); keep other tasks off those minutes.

// Every minute, so its one read per turn keeps an even pace; most runs find it is not yet due and exit. First, so it
// never waits behind a longer task.
Schedule::command('ingest:sepa-bathing-samples')->everyMinute()->withoutOverlapping(5)->reportToUptimeBovine('ingest:sepa-bathing-samples');

// Weekly re-checks sit off the minutes their frequent runs use, since the overlap lock is per command string. Locks
// expire after 30 minutes (an hour for the hourly run), so a killed run cannot stop a feed for the default 24 hours.
Schedule::command('ingest:overflows')->everyFifteenMinutes()->withoutOverlapping(30)->reportToUptimeBovine('ingest:overflows');
Schedule::command('ingest:gauges')->cron('1-59/15 * * * *')->withoutOverlapping(30)->reportToUptimeBovine('ingest:gauges');
Schedule::command('ingest:gauges --stations')->weeklyOn(1, '03:05')->reportToUptimeBovine('ingest:gauges-stations');
Schedule::command('rivers:positions')->dailyAt('03:30')->reportToUptimeBovine('rivers:positions');
// Soon after the gauges, whose read of every latest reading it shares, and often the slowest: up to 50 catch-ups.
Schedule::command('ingest:rainfall')->cron('3-59/15 * * * *')->withoutOverlapping(30)->reportToUptimeBovine('ingest:rainfall');
Schedule::command('ingest:rainfall --stations')->weeklyOn(1, '03:20')->reportToUptimeBovine('ingest:rainfall-stations');
Schedule::command('ingest:floods')->cron('6-59/15 * * * *')->withoutOverlapping(30)->reportToUptimeBovine('ingest:floods');
Schedule::command('ingest:floods --areas')->weeklyOn(1, '03:50')->reportToUptimeBovine('ingest:floods-areas');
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
// After the quarter hour's ingests: one rebuild of whatever they marked changed, instead of one per ingest. Marks an
// ingest leaves after it has started wait for the next run.
Schedule::command('regions:refresh')->cron('9-59/15 * * * *')->withoutOverlapping(30)->reportToUptimeBovine('regions:refresh');
