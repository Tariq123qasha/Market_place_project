<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderSequence extends Model
{
    protected $fillable = [
        'year',
        'last_id',
    ];

    protected $casts = [
        'year' => 'integer',
        'last_id' => 'integer',
    ];
}