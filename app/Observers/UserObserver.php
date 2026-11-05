<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class UserObserver
{
    public function created(User $user): void
    {
        // إنشاء المحفظة تلقائياً
      
    }
  public function updated(User $user): void
{
    Cache::forget("nav.menu.v3.{$user->id}");
    Cache::forget("nav.counts.u{$user->id}");
}
}