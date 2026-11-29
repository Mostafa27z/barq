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
            $table->string('booking_reference', 30)->unique();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('booked_by_id')->constrained('users')->restrictOnDelete();
            $table->string('booking_source', 30)->default('mobile_app');
            $table->string('passenger_name');
            $table->string('passenger_phone', 20)->index();
            $table->string('trip_type', 20)->default('one_way');
            $table->foreignId('outbound_trip_id')->constrained('trips')->restrictOnDelete();
            $table->foreignId('return_trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->unsignedSmallInteger('seats_count')->default(1);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('payment_method', 30)->default('mock_card');
            $table->string('payment_status', 30)->default('paid');
            $table->string('transaction_reference', 80)->nullable();
            $table->string('status', 20)->default('confirmed')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
