<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_content_items', function (Blueprint $table): void {
            $table->string('image_path')->nullable();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
        });

        $photos = [
            ['Serengeti Safari', 'serengeti-fly-in-safari-zanzibar', '/images/experiences/home-collage/serengeti.webp'],
            ['Mnemba Atoll', 'mnemba-atoll-snorkeling-dolphin-watching', '/images/tours/zanzibar-catalogue/mnemba-640.webp'],
            ['Stone Town', 'stone-town-guided-walking-tour', '/images/experiences/home-collage/stone-town.webp'],
            ['Jozani Forest', 'jozani-forest-guided-tour', '/images/experiences/home-collage/jozani.webp'],
            ['Sunset Dhow Cruise', 'zanzibar-sunset-dhow-cruise', '/images/experiences/home-collage/sunset-dhow.webp'],
        ];

        $now = now();
        DB::table('home_content_items')->insert(array_map(
            fn (int $order, array $photo) => [
                'section' => 'photo_collage', 'title' => $photo[0], 'meta' => $photo[1],
                'image_path' => $photo[2], 'sort_order' => $order, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ],
            array_keys($photos), $photos,
        ));
    }

    public function down(): void
    {
        DB::table('home_content_items')->where('section', 'photo_collage')->delete();
        Schema::table('home_content_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tour_id');
            $table->dropColumn('image_path');
        });
    }
};
