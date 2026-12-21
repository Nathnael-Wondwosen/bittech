<?php

namespace App\Notifications;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the office: a customer cancelled from their account. */
class BookingCancelledByCustomer extends Notification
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
            ->subject("Booking {$b->reference} cancelled by the customer")
            ->line("**{$b->customer_name}** ({$b->customer_phone}) cancelled {$b->vehicle?->name}, {$b->pickup_date->format('M j')} to {$b->return_date->format('M j, Y')}.")
            ->action('Open booking', BookingResource::getUrl('view', ['record' => $b]));
    }
}
