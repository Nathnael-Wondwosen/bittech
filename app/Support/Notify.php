<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sends notifications after the HTTP response has been delivered, so customers never
 * wait for the mail server, and a mail failure never breaks a booking.
 */
class Notify
{
    public static function office(Notification $notification): void
    {
        self::send(setting('email'), $notification);
    }

    public static function email(?string $address, Notification $notification): void
    {
        self::send($address, $notification);
    }

    private static function send(?string $address, Notification $notification): void
    {
        if (blank($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        defer(function () use ($address, $notification) {
            try {
                NotificationFacade::route('mail', $address)->notifyNow($notification);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
