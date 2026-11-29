<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 30)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained('trips')->restrictOnDelete();
            $table->string('leg_type', 20)->default('outbound');
            $table->foreignId('from_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('to_city_id')->constrained('cities')->restrictOnDelete();
            $table->string('passenger_name');
            $table->string('passenger_phone', 20);
            $table->string('seat_no', 10);
            $table->unsignedTinyInteger('is_active_seat')->nullable()->default(1);
            $table->decimal('price', 10, 2);
            $table->string('qr_token', 64)->unique();
            $table->string('boarding_status', 20)->default('pending')->index();
            $table->timestamp('boarded_at')->nullable();
            $table->foreignId('checked_by_supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['trip_id', 'seat_no', 'is_active_seat'], 'tickets_active_seat_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
