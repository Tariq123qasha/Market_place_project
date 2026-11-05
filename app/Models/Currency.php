<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    /**
     * الخصائص القابلة للتعبئة.
     */
    protected $fillable = [
        'code',
        'name',
        'symbol',
        'exchange_rate',
        'decimal_places',
        'decimal_separator',
        'thousands_separator',
        'symbol_position',
        'is_default',
        'is_active',
        'position',
    ];

    /**
     * التحويلات.
     */
    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'decimal_places' => 'integer',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    /**
     * نطاق العملات النشطة.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * نطاق العملة الافتراضية.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * تنسيق المبلغ حسب العملة.
     */
    public function format(float $amount): string
    {
        $formatted = number_format(
            $amount,
            $this->decimal_places,
            $this->decimal_separator,
            $this->thousands_separator
        );

        return $this->symbol_position === 'before'
            ? $this->symbol . $formatted
            : $formatted . ' ' . $this->symbol;
    }

    /**
     * تحويل مبلغ من العملة الأساسية لهذه العملة.
     */
    public function convertFromBase(float $amount): float
    {
        return round($amount * $this->exchange_rate, $this->decimal_places);
    }

    /**
     * تحويل مبلغ من هذه العملة للعملة الأساسية.
     */
    public function convertToBase(float $amount): float
    {
        if ($this->exchange_rate == 0) {
            return 0;
        }
        return round($amount / $this->exchange_rate, 2);
    }
}