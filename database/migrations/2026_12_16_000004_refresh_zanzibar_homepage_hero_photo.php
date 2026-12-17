<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_IMAGE = '/images/experiences/assad-hero-beach.webp';
    private const NEW_IMAGE = '/images/experiences/coast-rider-zanzibar-hero-2200.webp';
    private const OLD_ALT = 'White sand, turquoise water and a traditional dhow in Zanzibar';
    private const NEW_ALT = 'Aerial view of turquoise water along Zanzibar’s green coastline';

    public function up(): void
    {
        $this->replace(self::OLD_IMAGE, self::NEW_IMAGE, self::NEW_ALT);
    }

    public function down(): void
    {
        $this->replace(self::NEW_IMAGE, self::OLD_IMAGE, self::OLD_ALT);
    }

    private function replace(string $previous, string $image, string $alt): void
    {
        DB::table('hero_slides')
            ->where('title', 'Beautiful Zanzibar')
            ->where('image_path', $previous)
            ->update(['image_path' => $image, 'image_alt' => $alt]);
    }
};
