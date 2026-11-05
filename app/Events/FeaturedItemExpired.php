<?php

namespace App\Events;

use App\Models\Branch;
use Illuminate\Foundation\Events\Dispatchable;

class FeaturedItemExpired
{
    use Dispatchable;

    public function __construct(
        public string $type,
        public int $entityId,
        public ?Branch $branch = null
    ) {}
}