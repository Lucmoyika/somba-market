<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    public const DEFAULTS = [
        'platform_name' => 'Somba Market',
        'support_email' => '',
        'support_phone' => '',
        'support_address' => '',
        'default_currency' => 'CDF',
        'commission_rate' => '0.00',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    public static function values(): array
    {
        return array_replace(
            self::DEFAULTS,
            self::query()
                ->whereIn('key', array_keys(self::DEFAULTS))
                ->pluck('value', 'key')
                ->all()
        );
    }
}
