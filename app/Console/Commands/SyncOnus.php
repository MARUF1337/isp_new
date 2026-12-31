<?php

namespace App\Console\Commands;

use App\Models\OltDevice;
use App\Services\Olt\OltDiscoveryService;
use Illuminate\Console\Command;

/**
 * Re-checks ONUs on every enabled OLT (Telnet CLI discovery) and syncs the
 * list into onu_devices. Idempotent — safe to run on a schedule or by hand.
 */
class SyncOnus extends Command
{
    protected $signature = 'minju:sync-onus {--olt= : Only sync this OLT id} {--limit= : Process at most N OLTs}';

    protected $description = 'Discover ONUs on each OLT over Telnet (brand auto-detect) and sync them into the database';

    public function handle(OltDiscoveryService $discovery): int
    {
        $query = OltDevice::query()->where('is_enabled', true);

        if ($oltId = $this->option('olt')) {
            $query->whereKey($oltId);
        }

        $limit = (int) ($this->option('limit') ?: 0);
        $processed = 0;
        $failed = 0;

        foreach ($query->lazyById(50) as $olt) {
            if ($limit > 0 && $processed >= $limit) {
                break;
            }

            $processed++;
            $result = $discovery->sync($olt);

            $line = $olt->name.' ('.$olt->host.'): '.$result['message'];
            if ($result['ok']) {
                $this->info($line);
            } else {
                $this->error($line);
                $failed++;
            }

            // php artisan minju:sync-onus -v → dump the CLI output when nothing parsed
            if ((! $result['ok'] || $result['found'] === 0) && ($result['raw'] ?? '') !== '' && $this->output->isVerbose()) {
                $this->line($result['raw']);
            }
        }

        if ($processed === 0) {
            $this->warn('No enabled OLT devices found.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info("Synced {$processed} OLT(s)".($failed > 0 ? ", {$failed} failed" : '').'.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
