<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * الأعمدة القابلة للتعبئة.
     *
     * @var array<int, string>
     */
 
protected $fillable = [
    'key', 'value', 'group', 'type', 'description', 'is_public',
    'name', 'payload', // 👈 أضف payload
];

    protected $casts = [
        'is_public' => 'boolean',
    ];


    /**
     * الحصول على قيمة إعداد معين.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * تعيين قيمة إعداد معين.
     */
    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }
}