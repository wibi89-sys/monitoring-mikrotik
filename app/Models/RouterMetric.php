<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterMetric extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'router_id',
        'cpu_load',
        'free_memory',
        'total_memory',
        'uptime',
        'rx_bps',
        'tx_bps',
        'recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cpu_load' => 'integer',
            'free_memory' => 'integer',
            'total_memory' => 'integer',
            'rx_bps' => 'integer',
            'tx_bps' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function ramUsagePercent(): float
    {
        if ($this->total_memory <= 0) {
            return 0.0;
        }

        return round((($this->total_memory - $this->free_memory) / $this->total_memory) * 100, 1);
    }

    public function usedMemoryMb(): float
    {
        return round(($this->total_memory - $this->free_memory) / 1_048_576, 1);
    }

    public function totalMemoryMb(): float
    {
        return round($this->total_memory / 1_048_576, 1);
    }

    public static function formatBps(int $bps): string
    {
        if ($bps >= 1_000_000_000) {
            return round($bps / 1_000_000_000, 2).' Gbps';
        }
        if ($bps >= 1_000_000) {
            return round($bps / 1_000_000, 2).' Mbps';
        }
        if ($bps >= 1_000) {
            return round($bps / 1_000, 1).' Kbps';
        }

        return $bps.' bps';
    }
}
