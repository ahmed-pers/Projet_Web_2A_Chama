<?php

/**
 * Sends a real email using PHP's built-in mail().
 *
 * IMPORTANT (read this before you think it "doesn't work"):
 * XAMPP on Windows has NO mail server installed by default, so mail()
 * returns false until you tell PHP which SMTP server to use. The easiest
 * free option is a Gmail account + an "app password". See README.md,
 * section "Make the support email really send", for the exact steps
 * (editing php.ini and sendmail.ini).
 *
 * Once that's configured, this class needs no code change: it already
 * calls the real mail() function.
 */
class Mailer
{
    /**
     * @return bool true if PHP accepted the email for sending (does not
     *              guarantee delivery, same as everywhere else with mail())
     */
    public static function send(string $to, string $subject, string $body): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $from = defined('SUPPORT_FROM_EMAIL') ? SUPPORT_FROM_EMAIL : 'support@smartvet.tn';

        $headers = "From: Smart Vet Support <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        // mail() wants \r\n for the Subject line too if it has extended characters,
        // and the body as plain text.
        $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        return @mail($to, $subject, $body, $headers);
    }
}
