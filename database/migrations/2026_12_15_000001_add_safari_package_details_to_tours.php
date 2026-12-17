<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->string('departure_location', 160)->nullable();
            $table->string('safari_type', 120)->nullable();
            $table->string('safari_package_key', 180)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->dropUnique(['safari_package_key']);
            $table->dropColumn(['departure_location', 'safari_type', 'safari_package_key']);
        });
    }
};
