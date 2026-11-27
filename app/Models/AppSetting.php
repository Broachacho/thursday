<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function valueFor(string $key, string $default): string
    {
        $value = static::query()->whereKey($key)->value('value');

        return $value === null ? $default : (string) $value;
    }
}
