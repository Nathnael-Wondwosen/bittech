<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();          // e.g. BT-2026-00042
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();

            // Customer (no account needed)
            $table->string('customer_name', 120);
            $table->string('customer_phone', 30);
            $table->string('customer_email', 150)->nullable();

            // Trip
            $table->date('pickup_date');
            $table->date('return_date');
            $table->unsignedSmallInteger('days');
            $table->boolean('with_driver')->default(false);
            $table->string('pickup_location', 160)->nullable();
            $table->text('notes')->nullable();

            // Price snapshot at time of booking (ETB) — never trust later rate changes
            $table->decimal('daily_rate', 12, 2);
            $table->decimal('driver_daily_rate', 12, 2)->default(0);
            $table->decimal('rental_total', 12, 2);
            $table->decimal('driver_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('deposit_amount', 12, 2)->default(0);

            // Workflow
            $table->string('status', 20)->default('pending');   // App\Enums\BookingStatus
            $table->text('admin_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Audit
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();

            // Overlap queries: vehicle + status + date range
            $table->index(['vehicle_id', 'status', 'pickup_date', 'return_date'], 'bookings_availability_index');
            $table->index(['status', 'pickup_date']);
            $table->index('customer_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
