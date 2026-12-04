<?php

namespace App\Console\Commands;

use App\Models\RouterClientActivity;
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
    protected $description = 'Delete router_metrics and client activities older than 7 days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cutoff = now()->subDays(7);

        $deletedMetrics = RouterMetric::query()
            ->where('recorded_at', '<', $cutoff)
            ->delete();

        $deletedActivities = RouterClientActivity::query()
            ->where('last_seen_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deletedMetrics} metrics and {$deletedActivities} client activity records.");

        return self::SUCCESS;
    }
}
