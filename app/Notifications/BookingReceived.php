<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\RoutesToCustomer;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the customer: we received your request. */
class BookingReceived extends Notification
{
    use RoutesToCustomer;

    public function __construct(public Booking $booking) {}

    public function toSms(object $notifiable): string
    {
        $b = $this->booking;

        return "Bittech: we received your booking request {$b->reference} ({$b->vehicle->name}, "
            .$b->pickup_date->format('M j').'-'.$b->return_date->format('M j').'). We will call you shortly to confirm. '.setting('phone');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;

        return (new MailMessage)
            ->subject("We received your booking request ({$b->reference})")
            ->greeting("Hello {$b->customer_name},")
            ->line("Thank you for choosing Bittech. We have received your request for the **{$b->vehicle->full_name}**.")
            ->line('**Reference:** '.$b->reference)
            ->line('**Dates:** '.$b->pickup_date->format('D, M j').' → '.$b->return_date->format('D, M j, Y')." ({$b->days} day(s))")
            ->line('**Estimated total:** '.etb($b->total).($b->deposit_amount > 0 ? ' + refundable deposit '.etb($b->deposit_amount) : ''))
            ->line('Our team will call you shortly on '.$b->customer_phone.' to confirm. No payment is taken online.')
            ->when(setting('booking_notice'), fn (MailMessage $m, $notice) => $m->line($notice))
            ->action('Check your booking', route('booking.lookup', ['ref' => $b->reference]))
            ->salutation('Bittech General Trading · '.setting('phone'));
    }
}
