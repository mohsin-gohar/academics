<?php

namespace App\Services;

use Illuminate\Support\ConfigurationUrlParser;

/** A structural preflight only; actual inbox delivery is a separate release check. */
final class ProductionMailPolicy
{
    private const DELIVERY = ['smtp', 'sendmail', 'mailgun', 'ses', 'ses-v2', 'postmark', 'resend'];
    private const COMPOSITE = ['failover', 'roundrobin'];

    public static function permitsDelivery(mixed $default, mixed $mailers): bool
    {
        if (! is_string($default) || $default === '' || ! is_array($mailers)) {
            return false;
        }

        return self::validMailer($default, $mailers, []);
    }

    private static function validMailer(string $name, array $mailers, array $ancestors): bool
    {
        // Detect cycles before descending, including aliases for a composite mailer.
        if (in_array($name, $ancestors, true) || ! is_array($mailers[$name] ?? null)) {
            return false;
        }

        $mailer = $mailers[$name];
        // Match Laravel MailManager's effective URL-overridden driver/options.
        // A DSN can change even a nominal SMTP mailer into a non-delivery driver.
        if (isset($mailer['url'])) {
            try {
                if (! is_string($mailer['url']) || trim($mailer['url']) === '') {
                    return false;
                }
                $mailer = array_merge($mailer, (new ConfigurationUrlParser)->parseConfiguration($mailer));
                $mailer['transport'] = $mailer['driver'] ?? null;
            } catch (\Throwable) {
                return false;
            }
        }
        $transport = $mailer['transport'] ?? null;
        if (in_array($transport, self::DELIVERY, true)) {
            return true;
        }
        if (! in_array($transport, self::COMPOSITE, true) || ! is_array($mailer['mailers'] ?? null)
            || ! array_is_list($mailer['mailers']) || $mailer['mailers'] === []) {
            return false;
        }

        $ancestors[] = $name;
        foreach ($mailer['mailers'] as $child) {
            if (! is_string($child) || $child === '' || ! self::validMailer($child, $mailers, $ancestors)) {
                return false;
            }
        }

        return true;
    }
}
