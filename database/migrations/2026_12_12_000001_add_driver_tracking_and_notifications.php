<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->string('boarding_code', 20)->nullable()->after('trip_code');
            $table->decimal('current_lat', 10, 7)->nullable()->after('notes');
            $table->decimal('current_lng', 10, 7)->nullable()->after('current_lat');
            $table->decimal('current_bearing', 6, 2)->nullable()->after('current_lng');
            $table->decimal('current_speed', 6, 2)->nullable()->after('current_bearing');
            $table->timestamp('location_updated_at')->nullable()->after('current_speed');
        });

        Schema::table('trip_stops', function (Blueprint $table) {
            $table->timestamp('skipped_at')->nullable()->after('arrived_at');
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');

        Schema::table('trip_stops', function (Blueprint $table) {
            $table->dropColumn('skipped_at');
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn([
                'boarding_code',
                'current_lat',
                'current_lng',
                'current_bearing',
                'current_speed',
                'location_updated_at',
            ]);
        });
    }
};
