<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouterClient extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'router_id',
        'ip_address',
        'mac_address',
        'hostname',
        'comment',
        'dhcp_server',
        'lease_status',
        'expires_after',
        'active_connections',
        'is_blocked',
        'blocked_applied',
        'bandwidth_limit',
        'limit_applied',
        'last_seen',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active_connections' => 'integer',
            'is_blocked' => 'boolean',
            'blocked_applied' => 'boolean',
            'limit_applied' => 'boolean',
            'last_seen' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(RouterClientActivity::class);
    }
}
