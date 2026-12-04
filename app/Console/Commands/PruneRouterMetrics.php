<?php

namespace App\Console\Commands;

use App\Models\RouterMetric;
use Illuminate\Console\Command;

class PruneRouterMetrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'metrics:prune';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete router_metrics older than 7 days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cutoff = now()->subDays(7);

        $deleted = RouterMetric::query()
            ->where('recorded_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} old router_metrics records.");

        return self::SUCCESS;
    }
}
