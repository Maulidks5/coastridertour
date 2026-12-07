<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNgorongoroDaySeeder extends Seeder
{
    private const PHOTOS = '/images/tours/serengeti-ngorongoro-safari/gallery/';

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()
                ->where('slug', 'ngorongoro-crater-day-safari')
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->firstOrFail();

            $tour->update([
                'cover_image_path' => self::PHOTOS.'ngorongoro-crater.webp',
                'excerpt' => 'Descend into Ngorongoro Crater on a guided day safari from Arusha, with crater fees, picnic lunch and return transport included.',
                'description' => "Depart from your confirmed Arusha hotel and travel through the highlands to the Ngorongoro Conservation Area. Descend into the crater in a safari 4x4 and explore the crater floor with your driver-guide. Stop for a picnic lunch at an approved site before continuing the drive and returning to Arusha.\n\nThe package includes conservation and crater service fees, picnic lunch and drinking water. The guide adjusts the route to park conditions and wildlife activity.",
                'meta_title' => 'Ngorongoro Crater Day Safari from Arusha | Coast Rider',
                'meta_description' => 'Explore Ngorongoro Crater on a guided day safari from Arusha with conservation and crater fees, picnic lunch and return hotel transport.',
            ]);

            $tour->images()->updateOrCreate(
                ['path' => self::PHOTOS.'crater-game-drive.webp'],
                ['alt_text' => 'Safari vehicles on a road in Ngorongoro Crater', 'sort_order' => 1],
            );
        });
    }
}
