<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 20)->unique()->after('name');
            $table->string('role', 30)->default('client')->index()->after('phone');
            $table->string('national_id', 20)->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('national_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role', 'national_id', 'is_active']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
