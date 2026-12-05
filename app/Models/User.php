<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'permissions', 'whatsapp_number', 'notify_whatsapp'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_OPERATOR = 'operator';

    /**
     * @var array<string, string>
     */
    public const PERMISSION_LABELS = [
        'view_dashboard' => 'Lihat Dashboard & Detail Router',
        'manage_routers' => 'Kelola Router (Tambah / Edit / Hapus / Token / Script)',
        'view_clients' => 'Lihat Monitor Client LAN (DHCP)',
        'block_clients' => 'Hentikan / Buka Blokir Akses Client',
        'manage_settings' => 'Kelola Pengaturan & Notifikasi',
        'manage_users' => 'Kelola Akun Pengguna & Hak Akses',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'notify_whatsapp' => 'boolean',
        ];
    }

    public function routers(): BelongsToMany
    {
        return $this->belongsToMany(Router::class)->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $permissions = $this->permissions ?? ['view_dashboard'];

        return in_array($permission, $permissions, true);
    }

    public function canAccessRouter(Router|int $router): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $routerId = $router instanceof Router ? $router->id : $router;

        if ($this->relationLoaded('routers')) {
            return $this->routers->contains('id', $routerId);
        }

        return $this->routers()->where('routers.id', $routerId)->exists();
    }

    /**
     * @return Builder<Router>
     */
    public function accessibleRouters(): Builder
    {
        if ($this->isAdmin()) {
            return Router::query();
        }

        return Router::query()->whereHas('users', function (Builder $query): void {
            $query->where('users.id', $this->id);
        });
    }

    /**
     * Normalize Indonesian/international WhatsApp number to digits (e.g. 62812...).
     */
    public static function normalizeWhatsapp(?string $number): ?string
    {
        if ($number === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($number)) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
