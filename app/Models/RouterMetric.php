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
}
