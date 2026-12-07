<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNorthernCircuitSeeder extends Seeder
{
    private const PHOTOS = '/images/tours/northern-circuit-safari/';

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()
                ->where('slug', 'northern-circuit-safari')
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->firstOrFail();

            $tour->update([
                'cover_image_path' => self::PHOTOS.'cover.webp',
                'excerpt' => 'Explore Tarangire, Ngorongoro Crater and Lake Manyara on a three-day private safari from Arusha.',
                'description' => "Start in Arusha and spend your first day among Tarangire’s baobabs, looking for elephants and other wildlife with your driver-guide. On day two, descend into Ngorongoro Crater for a guided game drive. Finish with a visit to Lake Manyara before returning to Arusha.\n\nTravel in a private 4x4 and stay two nights at a standard lodge or tented camp. Wildlife sightings and game-drive routes depend on conditions in each park.",
                'meta_title' => '3-Day Northern Circuit Safari from Arusha | Coast Rider',
                'meta_description' => 'Explore Tarangire, Ngorongoro Crater and Lake Manyara on a private three-day safari with a driver-guide and two nights of accommodation.',
            ]);

            foreach ([
                ['tarangire-elephant.webp', 'Elephant on the Tarangire savanna'],
                ['ngorongoro-zebras.webp', 'Zebras grazing in the Ngorongoro landscape'],
                ['manyara-zebras.webp', 'Zebras and flamingos beside Lake Manyara'],
                ['manyara-flamingos.webp', 'Flamingos wading in a Tanzanian lake'],
            ] as $index => [$file, $alt]) {
                $tour->images()->updateOrCreate(
                    ['path' => self::PHOTOS.'gallery/'.$file],
                    ['alt_text' => $alt, 'sort_order' => $index + 1],
                );
            }
        });
    }
}
