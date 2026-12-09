<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Runs on every successful login.
 *
 * Three jobs:
 *   1. Stamp users.last_login_at
 *   2. Write a row to audit_logs, which is the table Milestone 5 builds on
 *   3. Email a heads up when someone other than me signs in
 *
 * The email is sent after the response has already gone to the browser, so a
 * slow or broken mail server can never delay or break someone's login.
 */
class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        $request = request();

        $ip = $request?->ip();
        $agent = substr((string) $request?->userAgent(), 0, 255);

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        // Audit trail. Wrapped so a logging problem never blocks a login.
        try {
            AuditLog::create([
                'user_id' => $user->id,
                'event' => 'login',
                'auditable_type' => $user::class,
                'auditable_id' => $user->id,
                'company_id' => $user->company_id,
                'ip_address' => $ip,
                'user_agent' => $agent,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Could not write login to audit log: '.$e->getMessage());
        }

        $this->notify($user, $ip, $agent);
    }

    private function notify($user, ?string $ip, ?string $agent): void
    {
        if (! config('portal.login_alerts.enabled')) {
            return;
        }

        $to = config('portal.login_alerts.to');

        if (! $to) {
            return;
        }

        // Do not email myself about my own logins.
        $ignored = array_filter(array_map('trim', explode(',', (string) config('portal.login_alerts.ignore'))));

        if (in_array(strtolower($user->email), array_map('strtolower', $ignored), true)) {
            return;
        }

        $body = implode("\n", [
            'Someone signed in to the Orion DOT portal.',
            '',
            'Name:    '.$user->name,
            'Email:   '.$user->email,
            'Role:    '.($user->role?->name ?? 'none'),
            'Time:    '.now()->setTimezone(config('portal.login_alerts.timezone', 'Asia/Karachi'))->format('D j M Y, H:i').' (Pakistan time)',
            'IP:      '.($ip ?: 'unknown'),
            'Browser: '.($agent ?: 'unknown'),
            '',
            'Look the IP up at https://ipinfo.io/'.($ip ?: ''),
        ]);

        // afterResponse keeps the login fast: the page loads, then the mail goes.
        dispatch(function () use ($to, $user, $body) {
            try {
                Mail::raw($body, function ($message) use ($to, $user) {
                    $message->to($to)->subject('Portal login: '.$user->name);
                });
            } catch (\Throwable $e) {
                Log::warning('Could not send login alert: '.$e->getMessage());
            }
        })->afterResponse();
    }
}
