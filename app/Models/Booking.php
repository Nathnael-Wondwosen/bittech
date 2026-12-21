<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'reference', 'vehicle_id', 'customer_id', 'customer_name', 'customer_phone', 'customer_email',
        'pickup_date', 'return_date', 'days', 'with_driver', 'pickup_location', 'notes',
        'daily_rate', 'driver_daily_rate', 'rental_total', 'driver_total', 'total', 'deposit_amount',
        'status', 'admin_notes', 'confirmed_at', 'cancelled_at', 'completed_at', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'pickup_date' => 'date',
            'return_date' => 'date',
            'days' => 'integer',
            'with_driver' => 'boolean',
            'daily_rate' => 'decimal:2',
            'driver_daily_rate' => 'decimal:2',
            'rental_total' => 'decimal:2',
            'driver_total' => 'decimal:2',
            'total' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    /**
     * Blocking bookings whose date range overlaps [from, to] (inclusive).
     * Two ranges overlap when: existing.pickup <= to AND existing.return >= from.
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('pickup_date', '<=', $to)
            ->whereDate('return_date', '>=', $from);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Pending);
    }

    /** Waiting for an answer, or due to go out or come back today or earlier. */
    public function scopeNeedsAction(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('status', BookingStatus::Pending)
            ->orWhere(fn (Builder $q) => $q->where('status', BookingStatus::Confirmed)->whereDate('pickup_date', '<=', today()))
            ->orWhere(fn (Builder $q) => $q->where('status', BookingStatus::Active)->whereDate('return_date', '<=', today())));
    }

    /** @return array{0:string,1:string} A short "when" hint for staff, and its colour. */
    public function timing(): array
    {
        $out = $this->status === BookingStatus::Active;
        $days = (int) today()->diffInDays($out ? $this->return_date : $this->pickup_date);
        $count = abs($days).' '.str('day')->plural(abs($days));

        return match (true) {
            ! in_array($this->status, BookingStatus::blocking(), true) => [$this->days.' '.str('day')->plural($this->days), 'gray'],
            $out && $days < 0 => ["{$count} overdue", 'danger'],
            $out && $days === 0 => ['Due back today', 'warning'],
            $out => ["Back in {$count}", 'gray'],
            $days < 0 => ["Pickup was {$count} ago", 'danger'],
            $days === 0 => ['Pickup today', 'warning'],
            $days === 1 => ['Pickup tomorrow', 'info'],
            default => ["Pickup in {$count}", 'gray'],
        };
    }

    /** What staff should do with this booking now. */
    public function nextStep(): string
    {
        return match ($this->status) {
            BookingStatus::Pending => 'Call the customer, then press Confirm (or Cancel booking).',
            BookingStatus::Confirmed => 'When the customer collects the car, press Hand over car.',
            BookingStatus::Active => 'When the car comes back, press Mark returned.',
            BookingStatus::Completed => 'Finished. Nothing more to do.',
            BookingStatus::Cancelled => 'Cancelled. Nothing more to do.',
        };
    }

    public function addNote(string $note): void
    {
        $this->admin_notes = trim($this->admin_notes."\n".now()->format('Y-m-d H:i').' — '.$note);
    }

    public function whatsappUrl(): string
    {
        $number = preg_replace('/\D/', '', (string) $this->customer_phone);

        // wa.me needs the country code; local Ethiopian numbers are written 09… or 07….
        if (preg_match('/^0?([79]\d{8})$/', $number, $local)) {
            $number = '251'.$local[1];
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode("Hello {$this->customer_name}, about your booking {$this->reference}.");
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
