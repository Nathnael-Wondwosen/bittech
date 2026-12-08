<?php

namespace App\Notifications;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the office: a customer requested a booking on the website. */
class BookingRequested extends Notification
{
    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;

        return (new MailMessage)
            ->subject("New booking request {$b->reference} — {$b->vehicle->name}")
            ->greeting('New booking request')
            ->line("**{$b->customer_name}** · {$b->customer_phone}".($b->customer_email ? " · {$b->customer_email}" : ''))
            ->line("**Vehicle:** {$b->vehicle->full_name}")
            ->line('**Dates:** '.$b->pickup_date->format('D, M j').' → '.$b->return_date->format('D, M j, Y')." ({$b->days} day(s))")
            ->line('**Driver:** '.($b->with_driver ? 'Yes' : 'No'))
            ->line('**Total:** '.etb($b->total))
            ->when($b->notes, fn (MailMessage $m) => $m->line('**Notes:** '.$b->notes))
            ->action('Open booking', BookingResource::getUrl('view', ['record' => $b]))
            ->line('Please call the customer to confirm.');
    }
}
