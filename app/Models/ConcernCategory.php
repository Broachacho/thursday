<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $key
 *  @property string $name
 *  @property array|null $keywords_en
 */
class ConcernCategory extends Model
{
    protected $fillable = ['key', 'name', 'color', 'keywords_en', 'is_active'];

    protected function casts(): array
    {
        return [
            'keywords_en' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
