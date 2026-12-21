<?php

namespace App\Models;

use App\Notifications\CustomerPasswordReset;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** A website visitor with an account. Never has access to the admin panel. */
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Attaches the booking this browser has just made, if nobody else has it. */
    public function claimJustBooked(): void
    {
        if ($id = session()->pull('just_booked')) {
            Booking::query()->whereKey($id)->whereNull('customer_id')->update(['customer_id' => $this->getKey()]);
        }
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomerPasswordReset($token));
    }
}
