<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('to_city_id')->constrained('cities')->restrictOnDelete();
            $table->unsignedInteger('distance_km')->nullable();
            $table->unsignedInteger('duration_minutes');
            $table->decimal('one_way_price', 10, 2);
            $table->decimal('round_trip_discount', 10, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['from_city_id', 'to_city_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_routes');
    }
};
