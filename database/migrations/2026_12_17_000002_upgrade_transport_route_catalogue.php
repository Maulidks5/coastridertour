<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_routes', function (Blueprint $table) {
            $table->string('route_type', 24)->nullable();
            $table->string('route_key', 64)->nullable()->unique();
            $table->string('catalogue_key', 80)->nullable()->unique();
            $table->decimal('route_price', 10, 2)->nullable();
            $table->unsignedSmallInteger('passenger_capacity')->default(7);
            $table->unsignedSmallInteger('luggage_capacity')->nullable();
            $table->string('vehicle_category', 32)->default('private-vehicle');
            $table->unsignedTinyInteger('child_seat_capacity')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->text('itinerary')->nullable();
        });

        Schema::table('transport_requests', function (Blueprint $table) {
            $table->uuid('submission_key')->nullable()->unique();
            $table->json('quote_snapshot')->nullable();
            $table->string('hotel_name', 190)->nullable();
            $table->string('return_flight_number', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transport_requests', function (Blueprint $table) {
            $table->dropUnique(['submission_key']);
            $table->dropColumn(['submission_key', 'hotel_name', 'return_flight_number', 'quote_snapshot']);
        });
        Schema::table('transport_routes', function (Blueprint $table) {
            $table->dropUnique(['route_key']);
            $table->dropUnique(['catalogue_key']);
            $table->dropColumn([
                'route_type', 'route_key', 'catalogue_key', 'route_price', 'passenger_capacity',
                'luggage_capacity', 'vehicle_category', 'child_seat_capacity', 'is_verified',
                'is_featured', 'image_path', 'description', 'itinerary',
            ]);
        });
    }
};
