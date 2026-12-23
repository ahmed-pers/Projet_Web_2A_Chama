<?php

/**
 * Sends a text message to a phone number.
 *
 * HONESTY NOTE: sending a real SMS needs a paid SMS gateway account
 * (for example Twilio, Vonage/Nexmo, or a local Tunisian SMS provider).
 * That is something only YOU can sign up for (it needs your own payment
 * details), so this class cannot magically text people on its own.
 *
 * What it DOES do right now:
 *   - it is called exactly where a real provider would be plugged in
 *   - it always returns false ("not sent"), so the backoffice shows an
 *     honest "not sent automatically" notice instead of pretending it worked
 *   - your reply text is still saved in the database either way, so you
 *     can always see and copy it from backoffice/messages.php
 *
 * TO CONNECT A REAL PROVIDER LATER (example with Twilio, ~5 minutes once
 * you have a Twilio account, a Twilio phone number and its Account SID +
 * Auth Token):
 *
 *   composer require twilio/sdk
 *   use Twilio\Rest\Client;
 *   $client = new Client($accountSid, $authToken);
 *   $client->messages->create($to, ['from' => $twilioNumber, 'body' => $message]);
 *   return true;
 *
 * Replace the body of send() below with that code once you have an account.
 */
class SmsSender
{
    public static function send(string $to, string $message): bool
    {
        // No SMS provider is configured yet - see the note above.
        return false;
    }
}
