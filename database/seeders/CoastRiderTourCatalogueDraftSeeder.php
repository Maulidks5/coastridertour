<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderTourCatalogueDraftSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = require __DIR__.'/data/zanzibar-tour-catalogue.php';
        $islandTours = [
            ...$catalogue['excursions'],
            ...$this->packages($catalogue['island-tour-packages'], 'zanzibar-excursions', 'Zanzibar Excursions', 'Zanzibar'),
            ...$this->packages($catalogue['zanzibar-holidays'], 'zanzibar-holiday', 'Zanzibar Holiday', 'Zanzibar'),
        ];
        $safaris = [
            ...$catalogue['zanzibar-safaris'],
            ...$this->packages($catalogue['mainland-safaris'], 'mainland-tanzania-safari', 'Mainland Tanzania Safari', 'Tanzania'),
            ...$catalogue['combined-safari'],
        ];

        DB::transaction(function () use ($islandTours, $safaris): void {
            $this->addDrafts($islandTours, 'zanzibar_tour', 'island-tours', 'Zanzibar Tours', '/images/experiences/hero-ocean.webp');
            $this->addDrafts($safaris, 'safari', 'tanzania-safaris', 'Tanzania Safaris', '/images/experiences/hero-safari.webp');
        });
    }

    private function packages(array $prices, string $slugPrefix, string $title, string $location): array
    {
        $packages = [];
        foreach ($prices as $days => $price) {
            $nights = $days - 1;
            $nightLabel = $nights === 1 ? 'Night' : 'Nights';
            $packages[] = [
                "{$slugPrefix}-{$days}-day",
                "{$days}-Day {$title}",
                "{$days} Days / {$nights} {$nightLabel}",
                $location,
                $price,
            ];
        }

        return $packages;
    }

    private function addDrafts(array $entries, string $type, string $categorySlug, string $categoryName, string $cover): void
    {
        $category = TourCategory::query()->firstOrCreate(['slug' => $categorySlug], ['name' => $categoryName]);

        foreach ($entries as $index => [$slug, $title, $duration, $location, $referencePrice]) {
            Tour::query()->firstOrCreate(['slug' => $slug], [
                'tour_category_id' => $category->id,
                'experience_type' => $type,
                'title' => $title,
                'excerpt' => $title.' in '.$location.'.',
                'description' => 'The itinerary, meeting arrangements, included services and group rates are confirmed with Coast Rider for each departure.',
                'duration' => $duration,
                'location' => $location,
                'price' => $referencePrice,
                'currency' => 'USD',
                'cover_image_path' => $cover,
                'shared_available' => false,
                'private_available' => false,
                'is_published' => false,
                'sort_order' => 500 + $index,
            ]);
        }
    }
}
