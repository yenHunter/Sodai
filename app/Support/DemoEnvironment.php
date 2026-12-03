<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Hardens a public demo deployment.
 *
 * Setting QUEUE_CONNECTION=sync and MAIL_MAILER=log in the demo's .env is not
 * a guarantee: the file is copied from a real deployment, someone can point a
 * mailer at SMTP, and code can ask for a mailer by name. So when demo mode is
 * on, every configured mailer is replaced with the log transport and the
 * queue is forced to sync. Guests can still exercise registration, password
 * reset and guest checkout — the messages are written to the log instead of
 * being delivered.
 *
 * The same flag drives the notice bar and the admin write guard (see
 * App\Http\Middleware\DemoGuard); this class owns the configuration they read.
 */
final class DemoEnvironment
{
    public static function enabled(): bool
    {
        return (bool) config('demo.enabled', false);
    }

    /**
     * The sentence the demo notice bar leads with, or null when there is
     * nothing to say (demo mode off, or DEMO_NOTICE set to an empty string).
     */
    public static function notice(): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        $notice = trim((string) config('demo.notice', ''));

        return $notice === '' ? null : $notice;
    }

    /**
     * The seeded accounts offered next to the notice. The password stays null
     * unless the deployment published one with DEMO_CREDENTIALS_PASSWORD.
     *
     * @return array{admin: string, customer: string, password: string|null}
     */
    public static function credentials(): array
    {
        $password = trim((string) config('demo.credentials.password', ''));

        return [
            'admin' => (string) config('demo.credentials.admin_email', ''),
            'customer' => (string) config('demo.credentials.customer_email', ''),
            'password' => $password === '' ? null : $password,
        ];
    }

    /**
     * Admin writes a single IP may make per minute while the demo is public.
     */
    public static function writeLimit(): int
    {
        return max(1, (int) config('demo.write_limit', 30));
    }

    public static function enforce(): void
    {
        if (! self::enabled()) {
            return;
        }

        $configuredMailer = config('mail.default');
        $logChannel = config('mail.mailers.log.channel');

        $logMailer = array_filter([
            'transport' => 'log',
            'channel' => $logChannel,
        ], fn ($value) => $value !== null);

        $mailers = [];

        foreach (array_keys((array) config('mail.mailers', [])) as $name) {
            $mailers[$name] = $logMailer;
        }

        // mail.default is about to point at "log", so that mailer has to exist
        // even when the copied config never defined it — otherwise every send
        // throws "Mailer [log] is not defined" instead of being logged.
        $mailers['log'] = $logMailer;

        config([
            'mail.default' => 'log',
            'mail.mailers' => $mailers,
            'queue.default' => 'sync',
        ]);

        if ($configuredMailer !== 'log') {
            Log::warning('Demo mode forced the mail transport to log.', [
                'configured_mailer' => $configuredMailer,
            ]);
        }
    }
}
