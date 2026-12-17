<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->string('zanzibar_package_key', 180)->nullable()->unique();
            $table->string('pricing_unit', 12)->nullable();
            $table->string('meeting_location')->nullable();
            $table->text('important_information')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->json('enquiry_options')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('enquiry_options'));
        Schema::table('tours', function (Blueprint $table): void {
            $table->dropUnique(['zanzibar_package_key']);
            $table->dropColumn(['zanzibar_package_key', 'pricing_unit', 'meeting_location', 'important_information']);
        });
    }
};
