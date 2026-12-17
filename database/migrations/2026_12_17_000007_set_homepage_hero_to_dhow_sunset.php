<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PREVIOUS_IMAGE = '/images/experiences/coast-rider-home-hero/hero-2200.webp';
    private const NEW_IMAGE = '/images/experiences/coast-rider-home-hero/dhow-sunset-1672.webp';

    public function up(): void
    {
        DB::table('hero_slides')
            ->where('image_path', self::PREVIOUS_IMAGE)
            ->update([
                'image_path' => self::NEW_IMAGE,
                'image_alt' => 'Traditional dhow sailing across the Indian Ocean at sunset',
                'image_position' => 'center',
            ]);
    }

    public function down(): void
    {
        DB::table('hero_slides')
            ->where('image_path', self::NEW_IMAGE)
            ->update([
                'image_path' => self::PREVIOUS_IMAGE,
                'image_alt' => 'Palm-fringed Zanzibar shoreline beside clear turquoise water',
                'image_position' => 'center',
            ]);
    }
};
