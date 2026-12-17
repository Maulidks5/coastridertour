<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CoastRiderSafariPackagesSeeder extends Seeder
{
    public function run(): void
    {
        $packages = json_decode(file_get_contents(__DIR__.'/data/coast-rider-safari-packages.json'), true, flags: JSON_THROW_ON_ERROR);
        $preview = app()->environment('local', 'testing');

        DB::transaction(function () use ($packages, $preview): void {
            $category = TourCategory::query()->firstOrCreate(
                ['slug' => 'tanzania-safaris'],
                ['name' => 'Tanzania Safaris', 'is_active' => true],
            );

            $alreadyImported = Tour::query()->whereNotNull('safari_package_key')->exists();

            foreach ($packages as $index => $package) {
                $tour = Tour::query()->firstOrNew(['safari_package_key' => $package['slug']]);

                if ($tour->exists) {
                    // Keep administrator edits and publication decisions on subsequent imports.
                    continue;
                }

                if (Tour::query()->where('slug', $package['slug'])->exists()) {
                    throw new RuntimeException("Existing tour uses reserved safari slug: {$package['slug']}");
                }

                $tour->fill([
                    'slug' => $package['slug'],
                    'tour_category_id' => $category->id,
                    'experience_type' => 'safari',
                    'title' => $package['title'],
                    'excerpt' => $package['overview'],
                    'description' => $package['overview'],
                    'duration' => $package['duration'],
                    'location' => $package['location'],
                    'departure_location' => $package['departure_location'],
                    'safari_type' => $package['safari_type'],
                    'price' => $package['price'],
                    'shared_adult_price' => $package['price'],
                    'shared_available' => true,
                    'currency' => 'USD',
                    'cover_image_path' => $package['cover_image_path'],
                    'is_published' => $preview,
                    'is_popular' => $index < 3,
                    'is_featured' => $index < 3,
                    'sort_order' => $index + 1,
                    'meta_title' => $package['title'].' from '.$package['departure_location'],
                    'meta_description' => $package['overview'],
                ])->save();

                foreach ($package['highlights'] as $order => $label) {
                    $tour->highlights()->create(['label' => $label, 'sort_order' => $order]);
                }

                foreach (['included', 'excluded'] as $section) {
                    foreach ($package[$section] as $order => $label) {
                        $tour->inclusions()->create(['label' => $label, 'is_included' => $section === 'included', 'sort_order' => $order]);
                    }
                }

                foreach ($package['itinerary'] as $day => [$title, $description]) {
                    $tour->itineraryItems()->create(['time_label' => $package['itinerary_labels'][$day] ?? 'Day '.($day + 1), 'title' => $title, 'description' => $description, 'sort_order' => $day]);
                }

                foreach ($package['images'] as $order => $path) {
                    $tour->images()->create(['path' => $path, 'alt_text' => ucfirst(str_replace('-', ' ', pathinfo($path, PATHINFO_FILENAME))), 'sort_order' => $order]);
                }
            }

            if ($preview && ! $alreadyImported) {
                Tour::query()->where('experience_type', 'safari')->published()
                    ->whereNull('safari_package_key')
                    ->update(['is_published' => false]);
            }
        });
    }
}
