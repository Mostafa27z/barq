<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_code', 40)->unique();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->restrictOnDelete();
            $table->foreignId('from_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('to_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('bus_id')->constrained('buses')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('departure_date')->index();
            $table->dateTime('departure_at')->index();
            $table->dateTime('arrival_at');
            $table->decimal('price', 10, 2);
            $table->string('status', 30)->default('scheduled')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['from_city_id', 'to_city_id', 'departure_date', 'status'], 'trips_search_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
