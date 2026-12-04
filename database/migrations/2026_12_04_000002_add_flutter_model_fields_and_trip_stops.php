<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buses', function (Blueprint $table) {
            $table->string('company_name', 120)->nullable()->after('name');
            $table->string('seat_class', 50)->default('Standard')->after('company_name');
        });

        Schema::create('trip_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->unsignedSmallInteger('order_number');
            $table->string('title', 180);
            $table->dateTime('scheduled_at');
            $table->string('image_url', 500)->nullable();
            $table->string('asset_image_path', 255)->nullable();
            $table->boolean('is_next_stop')->default(false)->index();
            $table->boolean('is_expanded_by_default')->default(false);
            $table->string('theme_variant', 20)->default('teal');
            $table->timestamp('arrived_at')->nullable();
            $table->timestamps();

            $table->unique(['trip_id', 'order_number']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('boarding_stop_id')
                ->nullable()
                ->after('to_city_id')
                ->constrained('trip_stops')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('boarding_stop_id');
        });

        Schema::dropIfExists('trip_stops');

        Schema::table('buses', function (Blueprint $table) {
            $table->dropColumn(['company_name', 'seat_class']);
        });
    }
};
