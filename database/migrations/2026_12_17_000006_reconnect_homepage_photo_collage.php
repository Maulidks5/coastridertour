<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<string, array{title: string, meta: string}> */
    private const UPDATES = [
        'Mnemba Atoll' => [
            'title' => 'Menai Bay Dhow Adventure',
            'meta' => 'menai-bay-dhow-day-adventure',
        ],
        'Stone Town' => [
            'title' => 'Stone Town',
            'meta' => 'historic-stone-town-tour',
        ],
        'Jozani Forest' => [
            'title' => 'Jozani Forest',
            'meta' => 'jozani-forest-national-park',
        ],
        'Sunset Dhow Cruise' => [
            'title' => 'Private Sunset Dinner Cruise',
            'meta' => 'private-sunset-dinner-dhow-cruise',
        ],
    ];

    public function up(): void
    {
        foreach (self::UPDATES as $previousTitle => $attributes) {
            DB::table('home_content_items')
                ->where('section', 'photo_collage')
                ->where('title', $previousTitle)
                ->update($attributes);
        }
    }

    public function down(): void
    {
        $restore = [
            'Menai Bay Dhow Adventure' => ['title' => 'Mnemba Atoll', 'meta' => 'mnemba-atoll-snorkeling-dolphin-watching'],
            'Stone Town' => ['title' => 'Stone Town', 'meta' => 'stone-town-guided-walking-tour'],
            'Jozani Forest' => ['title' => 'Jozani Forest', 'meta' => 'jozani-forest-guided-tour'],
            'Private Sunset Dinner Cruise' => ['title' => 'Sunset Dhow Cruise', 'meta' => 'zanzibar-sunset-dhow-cruise'],
        ];

        foreach ($restore as $currentTitle => $attributes) {
            DB::table('home_content_items')
                ->where('section', 'photo_collage')
                ->where('title', $currentTitle)
                ->update($attributes);
        }
    }
};
