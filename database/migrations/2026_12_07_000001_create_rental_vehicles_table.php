<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 24)->unique();
            $table->string('name', 100);
            $table->unsignedTinyInteger('passengers');
            $table->string('image_path');
            $table->string('currency', 3)->default('USD');
            $table->decimal('self_drive_rate', 8, 2)->nullable();
            $table->decimal('with_driver_rate', 8, 2)->nullable();
        });

        DB::table('rental_vehicles')->insert([
            ['category' => 'sedan', 'name' => 'Private Car', 'passengers' => 3, 'image_path' => '/images/experiences/transport-sedan.jpg'],
            ['category' => 'suv-minivan', 'name' => 'SUV / Minivan', 'passengers' => 6, 'image_path' => '/images/experiences/transport-minivan.jpg'],
            ['category' => 'van', 'name' => 'Private Van', 'passengers' => 14, 'image_path' => '/images/experiences/transport-van.jpg'],
            ['category' => 'minibus', 'name' => 'Minibus', 'passengers' => 28, 'image_path' => '/images/experiences/transport-minibus.jpg'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_vehicles');
    }
};
