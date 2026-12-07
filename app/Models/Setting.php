<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Default application branding & UI display texts.
     *
     * @return array<string, string>
     */
    public static function brandingDefaults(): array
    {
        return [
            'app_name' => (string) config('app.name', 'Monitoring Mikrotik'),
            'app_tagline' => 'NOC Multi-Router & ISP',
            'app_credit' => 'Monitoring Mikrotik • NOC Network Monitor',
            'login_subtitle' => 'Masuk ke NOC Dashboard untuk memantau router & ISP',
            'dashboard_title' => 'NOC Monitoring Dashboard',
            'dashboard_subtitle' => 'Status realtime router MikroTik dan konektivitas multi-ISP',
        ];
    }

    /**
     * Load application branding settings merged with defaults.
     *
     * @return array<string, string>
     */
    public static function branding(): array
    {
        $defaults = static::brandingDefaults();

        try {
            $stored = static::query()
                ->whereIn('key', array_keys($defaults))
                ->pluck('value', 'key')
                ->all();
        } catch (\Throwable) {
            return $defaults;
        }

        $result = [];
        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $stored)) {
                $result[$key] = $default;

                continue;
            }

            $value = trim((string) ($stored[$key] ?? ''));
            if ($key === 'app_name' || $key === 'dashboard_title') {
                $result[$key] = $value !== '' ? $value : $default;
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Retrieve a setting value by key with an optional fallback.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->find($key);

        return $setting !== null ? $setting->value : $default;
    }

    /**
     * Store or update a setting value by key.
     */
    public static function setValue(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value !== null ? (string) $value : null],
        );
    }
}
