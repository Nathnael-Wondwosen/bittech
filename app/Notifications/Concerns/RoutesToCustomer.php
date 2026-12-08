<?php

namespace App\Notifications\Concerns;

use App\Notifications\Channels\SmsChannel;

/** Customer notifications go by e-mail and/or SMS, depending on which contact details exist. */
trait RoutesToCustomer
{
    public function via(object $notifiable): array
    {
        return array_values(array_filter([
            $notifiable->routeNotificationFor('mail', $this) ? 'mail' : null,
            $notifiable->routeNotificationFor('sms', $this) ? SmsChannel::class : null,
        ]));
    }
}
