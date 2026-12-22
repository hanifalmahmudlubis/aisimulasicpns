<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Pengaturan yang diubah admin. Nilai bawaannya ada di config/cpns.php. */
class Setting extends Model
{
    use Audited;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['value' => 'json'];

    public static function values(): array
    {
        $saved = Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());

        return array_replace(config('cpns.settings'), array_intersect_key($saved, config('cpns.settings')));
    }

    public static function get(string $key): mixed
    {
        return static::values()[$key];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('settings'));
    }
}
