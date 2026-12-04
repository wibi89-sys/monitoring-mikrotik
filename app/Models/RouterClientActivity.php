<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterClientActivity extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'router_client_id',
        'router_id',
        'domain',
        'dst_address',
        'dst_port',
        'protocol',
        'hit_count',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dst_port' => 'integer',
            'hit_count' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(RouterClient::class, 'router_client_id');
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    /**
     * Friendly label for well-known destination ports.
     */
    public function serviceLabel(): string
    {
        return match ($this->dst_port) {
            80 => 'HTTP',
            443 => 'HTTPS/QUIC',
            53 => 'DNS',
            22 => 'SSH',
            21 => 'FTP',
            25, 465, 587 => 'SMTP',
            3389 => 'RDP',
            8291 => 'Winbox',
            default => strtoupper($this->protocol),
        };
    }
}
