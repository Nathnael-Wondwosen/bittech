<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_category_id')->constrained()->restrictOnDelete();

            // Identity
            $table->string('make', 60);
            $table->string('model', 80);
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('slug', 160)->unique();
            $table->string('plate_number', 30)->nullable()->unique();
            $table->string('color', 40)->nullable();

            // Specifications
            $table->string('transmission', 20);          // App\Enums\Transmission
            $table->string('fuel_type', 20);             // App\Enums\FuelType
            $table->unsignedTinyInteger('seats')->default(5);
            $table->unsignedTinyInteger('doors')->nullable();
            $table->unsignedTinyInteger('luggage')->nullable();
            $table->string('engine', 40)->nullable();
            $table->json('features')->nullable();        // ["Air conditioning", "Bluetooth", ...]
            $table->text('description')->nullable();

            // Pricing (ETB)
            $table->string('listing_type', 10)->default('rent'); // App\Enums\ListingType
            $table->decimal('daily_rate', 12, 2)->nullable();
            $table->decimal('weekly_rate', 12, 2)->nullable();   // price per day when renting 7+ days
            $table->decimal('monthly_rate', 12, 2)->nullable();  // price per day when renting 30+ days
            $table->decimal('driver_daily_rate', 12, 2)->nullable();
            $table->boolean('driver_required')->default(false);
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->decimal('sale_price', 14, 2)->nullable();

            // Visibility & state
            $table->string('status', 20)->default('available'); // App\Enums\VehicleStatus
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'status']);
            $table->index(['is_published', 'is_featured']);
            $table->index(['listing_type', 'is_published']);
            $table->index('daily_rate');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
