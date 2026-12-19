<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'label_bn',
        'type',
        'options',
        'description',
        'is_public',
    ];

    protected $casts = [
        'value' => 'array',
        'options' => 'array',
        'is_public' => 'boolean',
    ];

    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, $value, string $group = 'general'): self
    {
        $setting = static::updateOrCreate(['key' => $key], [
            'value' => $value,
            'group' => $group,
        ]);
        
        return $setting;
    }

    public static function getGroup(string $group): \Illuminate\Support\Collection
    {
        return static::byGroup($group)->get();
    }
}