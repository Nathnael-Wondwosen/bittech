<?php

namespace App\Notifications\Channels;

use App\Support\PhoneNumber;
use App\Support\Sms\SmsGateway;
use Illuminate\Notifications\Notification;

/** Notification channel: uses the notification's toSms() and the notifiable's "sms" route. */
class SmsChannel
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $to = PhoneNumber::toE164($notifiable->routeNotificationFor('sms', $notification));

        if ($to === null || ! method_exists($notification, 'toSms')) {
            return;
        }

        $message = trim((string) $notification->toSms($notifiable));

        if ($message !== '') {
            $this->gateway->send($to, $message);
        }
    }
}
