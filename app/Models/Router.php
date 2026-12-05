<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Router extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'router_name',
        'location',
        'api_token',
        'board_name',
        'ros_version',
        'serial_number',
        'public_ip',
        'last_seen',
        'status',
        'last_alerted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen' => 'datetime',
            'last_alerted_at' => 'datetime',
        ];
    }

    /**
     * Generate a unique 64-character API token for a MikroTik router.
     */
    public static function generateApiToken(): string
    {
        return Str::random(64);
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(RouterMetric::class);
    }

    public function latestMetric(): HasOne
    {
        return $this->hasOne(RouterMetric::class)->latestOfMany('recorded_at');
    }

    public function isps(): HasMany
    {
        return $this->hasMany(RouterIsp::class);
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(AlertLog::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(RouterClient::class);
    }

    public function clientActivities(): HasMany
    {
        return $this->hasMany(RouterClientActivity::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function hosts(): HasMany
    {
        return $this->hasMany(RouterHost::class);
    }
}
