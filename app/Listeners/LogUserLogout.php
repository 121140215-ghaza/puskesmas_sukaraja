<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Logout;
use App\Models\UserAuthHistory;
use Illuminate\Support\Str;

class LogUserLogout
{
    public function handle(Logout $event): void
    {
        // kadang logout tanpa user (session timeout)
        if (!$event->user) return;

        UserAuthHistory::create([
            'id' => (string) Str::uuid(),
            'id_pengguna' => $event->user->id_pengguna,
            'event' => 'logout',
            'logged_at' => now(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
