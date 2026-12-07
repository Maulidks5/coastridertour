<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceImages(reverse: false);
    }

    public function down(): void
    {
        $this->replaceImages(reverse: true);
    }

    private function replaceImages(bool $reverse): void
    {
        foreach (['beach', 'safari', 'culture', 'jozani', 'spice'] as $scene) {
            $previous = "/images/experiences/zola-hero-{$scene}-v2.webp";
            $replacement = "/images/experiences/assad-hero-{$scene}.webp";

            DB::table('hero_slides')
                ->where('image_path', $reverse ? $replacement : $previous)
                ->update(['image_path' => $reverse ? $previous : $replacement]);
        }
    }
};
