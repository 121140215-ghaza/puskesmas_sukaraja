<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use App\Models\UserAuthHistory;
use Illuminate\Support\Str;

class LogUserLogin
{
    public function handle(Login $event): void
    {
        UserAuthHistory::create([
            'id' => (string) Str::uuid(),
            'id_pengguna' => $event->user->id_pengguna,
            'event' => 'login',
            'logged_at' => now(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
