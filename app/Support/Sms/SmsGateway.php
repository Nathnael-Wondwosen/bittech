<?php

namespace App\Support\Sms;

/**
 * Sends a text message. Implement this for the chosen SMS provider and register it in
 * AppServiceProvider under a new SMS_DRIVER name; nothing else in the app needs to change.
 */
interface SmsGateway
{
    /** @param string $to Number in international format, e.g. +251911234567 */
    public function send(string $to, string $message): void;
}
