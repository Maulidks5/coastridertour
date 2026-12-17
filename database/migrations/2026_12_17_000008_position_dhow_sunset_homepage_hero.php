<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const IMAGE = '/images/experiences/coast-rider-home-hero/dhow-sunset-1672.webp';

    public function up(): void
    {
        DB::table('hero_slides')
            ->where('image_path', self::IMAGE)
            ->update([
                'image_alt' => 'Traditional dhow sailing at sunset off Zanzibar',
                'image_position' => 'bottom',
            ]);
    }

    public function down(): void
    {
        DB::table('hero_slides')
            ->where('image_path', self::IMAGE)
            ->update([
                'image_alt' => 'Traditional dhow sailing across the Indian Ocean at sunset',
                'image_position' => 'center',
            ]);
    }
};
