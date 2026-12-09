<?php

class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $from = defined('SUPPORT_FROM_EMAIL') ? SUPPORT_FROM_EMAIL : 'support@smartvet.tn';

        $headers = "From: Smart Vet Support <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        return @mail($to, $subject, $body, $headers);
    }
}
