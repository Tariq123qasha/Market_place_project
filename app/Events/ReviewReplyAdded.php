<?php

namespace App\Events;

use App\Models\ReviewReply;
use Illuminate\Foundation\Events\Dispatchable;

class ReviewReplyAdded
{
    use Dispatchable;

    public function __construct(public ReviewReply $reply) {}
}