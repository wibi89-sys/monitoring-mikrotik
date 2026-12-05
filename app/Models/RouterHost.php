<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterHost extends Model
{
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const CATEGORY_LABELS = [
        'server' => 'Server Internal',
        'ap' => 'Access Point',
        'cctv' => 'CCTV / NVR',
        'switch' => 'Switch / Hub',
        'other' => 'Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'router_id',
        'name',
        'ip_address',
        'category',
        'status',
        'latency_ms',
        'consecutive_failures',
        'last_alerted_at',
        'last_checked_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latency_ms' => 'integer',
            'consecutive_failures' => 'integer',
            'last_alerted_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? ucfirst($this->category);
    }
}
