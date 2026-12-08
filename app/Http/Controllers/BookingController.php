<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Reached only through a signed URL issued right after the booking was created. */
    public function confirmed(Booking $booking): View
    {
        $booking->load('vehicle.media', 'vehicle.category');

        return view('pages.booking-confirmed', ['booking' => $booking]);
    }
}
