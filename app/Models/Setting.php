<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $value = static::query()
            ->where('setting_key', $key)
            ->value('setting_value');

        return $value ?? $default;
    }

    public static function setValue(string $key, mixed $value): static
    {
        return static::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value === null ? null : (string) $value]
        );
    }
}
