<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderTarangireDaySeeder extends Seeder
{
    private const PHOTOS = '/images/tours/northern-circuit-safari/';

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()
                ->where('slug', 'tarangire-day-safari')
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->firstOrFail();

            $tour->update([
                'cover_image_path' => self::PHOTOS.'cover.webp',
                'excerpt' => 'Spend a full day in Tarangire National Park with a guided game drive, Arusha hotel transfers and a picnic lunch.',
                'description' => "Leave Arusha in the morning for Tarangire National Park. Explore the river, woodland and open savanna in a safari 4x4. Your guide looks for elephant herds and other wildlife among the park’s baobabs. Stop for a picnic lunch before continuing the game drive and returning to Arusha in the evening.\n\nThe package includes park fees, a professional guide, lunch and drinking water. Your guide adjusts the route to park conditions and wildlife activity.",
                'meta_title' => 'Tarangire Day Safari from Arusha | Coast Rider',
                'meta_description' => 'Book a full-day Tarangire game drive from Arusha with a professional guide, park fees, picnic lunch and return hotel transport.',
            ]);

            $tour->images()->updateOrCreate(
                ['path' => self::PHOTOS.'gallery/tarangire-elephant.webp'],
                ['alt_text' => 'Elephant on the Tarangire savanna', 'sort_order' => 1],
            );
        });
    }
}
