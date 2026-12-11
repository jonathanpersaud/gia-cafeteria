<?php

namespace App\Support;

/**
 * True on dev/staging when email goes to the log instead of being sent. Then
 * sign-in codes and password-reset links are shown on screen so testers can
 * use them. Always false in production or with a real mailer.
 */
final class DevMail
{
    public static function showOnScreen(): bool
    {
        return ! app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true);
    }
}
