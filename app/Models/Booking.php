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
        'reference', 'vehicle_id', 'customer_name', 'customer_phone', 'customer_email',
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

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
