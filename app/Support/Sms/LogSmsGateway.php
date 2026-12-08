<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Log;

/** Development driver: writes messages to the log instead of sending them. */
class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): void
    {
        Log::info('SMS (not sent: SMS_DRIVER=log)', ['to' => $to, 'message' => $message]);
    }
}
