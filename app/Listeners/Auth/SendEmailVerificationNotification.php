<?php

namespace App\Listeners\Auth;

use App\Events\Auth\Registered;
use App\Services\VerificationService;

class SendEmailVerificationNotification
{
    protected $verificationService;

    public function __construct(VerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    public function handle(Registered $event): void
    {
        if ($event->user->email) {
            $this->verificationService->sendEmailVerification($event->user);
        }
    }
}