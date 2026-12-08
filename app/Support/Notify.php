<?php

namespace App\Support;

use App\Models\Booking;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sends notifications after the HTTP response has been delivered, so customers and staff
 * never wait for the mail/SMS provider, and a provider failure never breaks a booking.
 */
class Notify
{
    public static function office(Notification $notification): void
    {
        self::send(array_filter(['mail' => self::validEmail(setting('email'))]), $notification);
    }

    public static function email(?string $address, Notification $notification): void
    {
        self::send(array_filter(['mail' => self::validEmail($address)]), $notification);
    }

    /** To the customer of a booking, by e-mail (if given) and SMS. */
    public static function customer(Booking $booking, Notification $notification): void
    {
        self::send(array_filter([
            'mail' => self::validEmail($booking->customer_email),
            'sms' => PhoneNumber::toE164($booking->customer_phone),
        ]), $notification);
    }

    /** @param array<string, string> $routes */
    private static function send(array $routes, Notification $notification): void
    {
        if ($routes === []) {
            return;
        }

        defer(function () use ($routes, $notification) {
            $notifiable = new AnonymousNotifiable;

            foreach ($routes as $channel => $route) {
                $notifiable->route($channel, $route);
            }

            try {
                $notifiable->notifyNow($notification);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    private static function validEmail(?string $address): ?string
    {
        return filled($address) && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }
}
