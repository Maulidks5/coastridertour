<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Support\ZanzibarPricing;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CoastRiderZanzibarPackagesSeeder extends Seeder
{
    protected const CATALOGUE = 'coast-rider-zanzibar-packages.json';

    public const CATEGORIES = [
        'marine-adventures' => 'Marine Adventures',
        'culture-history' => 'Culture & History',
        'nature-wildlife' => 'Nature & Wildlife',
        'outdoor-adventures' => 'Outdoor Adventures',
        'combination-tours' => 'Combination Tours',
    ];

    public function run(bool $publish = false): void
    {
        $packages = $this->packages();

        DB::transaction(function () use ($packages, $publish): void {
            $categories = collect(static::CATEGORIES)->mapWithKeys(fn ($name, $slug) => [
                $slug => TourCategory::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true])->id,
            ]);

            foreach ($packages as $order => $package) {
                $slug = $package['slug'];
                $tour = Tour::query()->firstOrNew(['zanzibar_package_key' => $slug]);
                if ($tour->exists && $tour->zanzibar_pricing !== null) {
                    continue;
                }

                [$unit, $policy] = $this->pricing($package);
                $tour->fill([
                    'slug' => $slug, 'zanzibar_package_key' => $slug, 'title' => $package['title'],
                    'experience_type' => 'zanzibar_tour', 'tour_category_id' => $categories[$package['category']],
                    'excerpt' => $package['overview'], 'description' => $package['description'] ?? $package['overview'],
                    'duration' => $package['duration'], 'location' => $package['destination'],
                    'meeting_location' => $package['meeting'] ?? null, 'important_information' => $package['information'],
                    'price' => $package['price'], 'currency' => 'USD', 'pricing_unit' => $unit, 'zanzibar_pricing' => $policy,
                    'cover_image_path' => '/images/tours/'.$package['photos'][0], 'is_published' => false,
                    'is_popular' => $order < 3, 'is_featured' => $package['featured'] ?? ($order < 3), 'sort_order' => $order + 1,
                    'meta_title' => $package['title'], 'meta_description' => $package['overview'],
                ])->save();

                // Only replace the imported catalogue content on the first pricing-policy upgrade.
                $tour->highlights()->delete();
                $tour->inclusions()->delete();
                $tour->itineraryItems()->delete();

                foreach ($package['highlights'] as $index => $label) {
                    $tour->highlights()->create(['label' => $label, 'sort_order' => $index]);
                }

                foreach ([true => $package['included'], false => $package['excluded']] as $includedFlag => $items) {
                    foreach ($items as $index => $label) {
                        $tour->inclusions()->create(['label' => $label, 'is_included' => (bool) $includedFlag, 'sort_order' => $index]);
                    }
                }

                foreach ($package['itinerary'] as $index => $details) {
                    $tour->itineraryItems()->create(['time_label' => null, 'title' => $details, 'sort_order' => $index]);
                }

                $this->syncPhotos($tour, $package['photos']);
            }

            if ($publish) {
                $ids = Tour::query()->whereIn('zanzibar_package_key', array_column($packages, 'slug'))
                    ->whereNotNull('pricing_unit')->where('experience_type', 'zanzibar_tour')->lockForUpdate()->pluck('id');
                if ($ids->count() !== count($packages)) {
                    throw new RuntimeException('All approved Zanzibar packages must be ready before the catalogue is switched.');
                }

                if (app()->isProduction() && Tour::query()->whereKey($ids)->get()
                    ->contains(fn (Tour $tour) => ! ZanzibarPricing::supplierApproved($tour->zanzibar_pricing ?? []))) {
                    throw new RuntimeException('All packages require supplier verification before publication.');
                }

                Tour::query()->whereIn('experience_type', ['zanzibar_tour', 'water_sport'])
                    ->whereNotIn('id', $ids)->published()->update(['is_published' => false, 'archived_at' => now()]);
                Tour::query()->whereKey($ids)->update(['is_published' => true, 'archived_at' => null]);
            }
        }, 3);
    }

    public function refreshPhotos(): int
    {
        return DB::transaction(function (): int {
            $packages = collect($this->packages())->keyBy('slug');
            $tours = Tour::query()->whereIn('zanzibar_package_key', $packages->keys())
                ->where('experience_type', 'zanzibar_tour')->lockForUpdate()->get();
            if ($tours->count() !== $packages->count()) {
                throw new RuntimeException('Import the complete catalogue before refreshing its photos.');
            }

            foreach ($tours as $tour) {
                $this->syncPhotos($tour, $packages[$tour->zanzibar_package_key]['photos']);
            }

            return $tours->count();
        }, 3);
    }

    private function syncPhotos(Tour $tour, array $photos): void
    {
        $tour->update(['cover_image_path' => '/images/tours/'.$photos[0]]);
        $tour->images()->delete();
        foreach ($photos as $index => $photo) {
            [$directory, $file] = explode('/', $photo, 2);
            $credits = json_decode(file_get_contents(public_path("images/tours/{$directory}/CREDITS.json")), true, flags: JSON_THROW_ON_ERROR);
            $credit = collect($credits)->firstWhere('file', $file);
            $path = 'images/tours/'.$photo;
            if (! $credit || ! is_file(public_path($path))) {
                throw new RuntimeException("Missing Zanzibar photograph or credit: {$photo}");
            }
            $tour->images()->create(['path' => '/'.$path, 'alt_text' => $credit['description'] ?? $credit['title'], 'sort_order' => $index]);
        }
    }

    protected function pricing(array $package): array
    {
        $quad = $package['adult_rates'] === null;

        return [$quad ? 'quad' : 'person', [
            'adult_age' => 12, 'child_age' => 3, 'supplier_verified' => false,
            'shared' => $quad
                ? ['model' => 'vehicle', 'rate' => $package['price'], 'infant_policy' => 'request']
                : ['model' => 'tiered', 'tiers' => $package['adult_rates'], 'child' => $package['child_rate'], 'infant_policy' => 'request'],
            'private' => ['model' => 'quote', 'infant_policy' => 'request'],
        ]];
    }

    protected function packages(): array
    {
        return json_decode(file_get_contents(__DIR__.'/data/'.static::CATALOGUE), true, flags: JSON_THROW_ON_ERROR);
    }
}
