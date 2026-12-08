<?php

namespace App\Support\Sms;

/** SMS switched off: messages are silently dropped. */
class NullSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): void {}
}
