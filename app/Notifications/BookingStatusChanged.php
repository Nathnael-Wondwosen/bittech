<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\Concerns\RoutesToCustomer;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the customer: their booking was confirmed or cancelled by the office. */
class BookingStatusChanged extends Notification
{
    use RoutesToCustomer;

    /** Statuses the customer is told about. */
    public const NOTIFIES = [BookingStatus::Confirmed, BookingStatus::Cancelled];

    public function __construct(public Booking $booking) {}

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;
        $dates = $b->pickup_date->format('D, M j').' to '.$b->return_date->format('D, M j, Y');

        $mail = (new MailMessage)->greeting("Hello {$b->customer_name},");

        if ($b->status === BookingStatus::Confirmed) {
            return $mail
                ->subject("Your booking is confirmed ({$b->reference})")
                ->line("Good news: your booking for the **{$b->vehicle->full_name}** is confirmed.")
                ->line('**Reference:** '.$b->reference)
                ->line('**Dates:** '.$dates." ({$b->days} day(s))")
                ->line('**Total:** '.etb($b->total).($b->deposit_amount > 0 ? ' + refundable deposit '.etb($b->deposit_amount) : ''))
                ->when($b->pickup_location, fn (MailMessage $m) => $m->line('**Pick-up:** '.$b->pickup_location))
                ->line('Please bring your ID or passport and a valid driving licence.')
                ->when(setting('booking_notice'), fn (MailMessage $m, $notice) => $m->line($notice))
                ->action('Rental terms', route('terms'))
                ->salutation($this->signature());
        }

        return $mail
            ->subject("Your booking was cancelled ({$b->reference})")
            ->line("Your booking {$b->reference} for the {$b->vehicle->full_name} ({$dates}) has been cancelled.")
            ->line('If this is unexpected, or you would like other dates or another vehicle, please call us.')
            ->action('Browse vehicles', route('vehicles.index'))
            ->salutation($this->signature());
    }

    public function toSms(object $notifiable): string
    {
        $b = $this->booking;
        $phone = setting('phone');

        return $b->status === BookingStatus::Confirmed
            ? "Bittech: booking {$b->reference} CONFIRMED. {$b->vehicle->name}, {$b->pickup_date->format('M j')}-{$b->return_date->format('M j')}. Total ".etb($b->total).". Bring ID and driving licence. {$phone}"
            : "Bittech: booking {$b->reference} has been cancelled. For other dates or vehicles call {$phone}";
    }

    private function signature(): string
    {
        return 'Bittech General Trading · '.setting('phone');
    }
}
