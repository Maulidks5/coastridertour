<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderMikumiDaySeeder extends Seeder
{
    private const COVER = '/images/tours/mikumi-day-safari/cover.webp';

    private const GALLERY = [
        ['/images/tours/mikumi-day-safari/gallery/mikumi-zebra.webp', 'Zebra grazing in Mikumi National Park', 1],
        ['/images/tours/mikumi-day-safari/gallery/baby-elephant.webp', 'Young elephant among tall grass in Tanzania', 2],
        ['/images/tours/mikumi-day-safari/gallery/giraffes.webp', 'Giraffes crossing the Tanzanian savanna', 3],
        ['/images/tours/mikumi-day-safari/gallery/lion.webp', 'Lion seen during a Tanzania wildlife safari', 4],
        ['/images/tours/mikumi-day-safari/gallery/mikumi-landscape.webp', 'Open wildlife landscape in Mikumi National Park', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()
                ->where('slug', 'mikumi-day-safari-from-zanzibar')
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->firstOrFail();

            $tour->update([
                'cover_image_path' => self::COVER,
                'excerpt' => 'Explore Mikumi National Park on a full-day guided game drive with park entry, lunch and transfers from your confirmed Mikumi arrival point.',
                'description' => "Spend a full day exploring Mikumi National Park with a professional safari guide. The route follows park conditions and recent wildlife activity. Look for elephants, giraffes, zebras and other wildlife across the plains, with a break for lunch during the day.\n\nMeet the safari team at the confirmed Mikumi airstrip or mainland arrival point. The published ground package covers the park experience. We can quote Zanzibar flights and Zanzibar-side transfers separately, subject to schedules and availability.",
                'meta_title' => 'Mikumi Day Safari | Coast Rider Tour',
                'meta_description' => 'Explore Mikumi National Park on a full-day game drive with a professional guide, park entry and lunch. Ask for optional Zanzibar flight arrangements.',
            ]);

            foreach (self::GALLERY as [$path, $alt, $order]) {
                $tour->images()->updateOrCreate(
                    ['path' => $path],
                    ['alt_text' => $alt, 'sort_order' => $order],
                );
            }
        });
    }
}
