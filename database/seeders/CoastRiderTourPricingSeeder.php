<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

abstract class CoastRiderTourPricingSeeder extends Seeder
{
    protected function applyPricing(string $slug, array $package, array $faqs): void
    {
        DB::transaction(function () use ($slug, $package, $faqs): void {
            $tour = Tour::query()->where('slug', $slug)->lockForUpdate()->firstOrFail();
            [$solo, $pair, $three, $group, $child] = $package['rates'];

            $tour->fill($package['details'] + [
                'price' => $group,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'large_group_quote' => true,
            ]);
            $tour->per_adult_rates = [
                'adults' => [$solo, $pair, $three, $group],
                'child' => $child,
                'infant' => 0,
                'maxGuests' => $package['max_guests'],
            ];
            $tour->save();

            if (isset($package['highlights'])) {
                $tour->highlights()->delete();
                foreach ($package['highlights'] as $index => $label) {
                    $tour->highlights()->create(['label' => $label, 'sort_order' => $index + 1]);
                }
            }
            $tour->inclusions()->delete();
            foreach (['included' => true, 'excluded' => false] as $key => $included) {
                foreach ($package[$key] as $index => $label) {
                    $tour->inclusions()->create(['label' => $label, 'is_included' => $included, 'sort_order' => $index + 1]);
                }
            }
            if (isset($package['itinerary'])) {
                $tour->itineraryItems()->delete();
                foreach ($package['itinerary'] as $index => [$title, $description]) {
                    $tour->itineraryItems()->create(compact('title', 'description') + ['sort_order' => $index + 1]);
                }
            }
            $tour->faqs()->delete();
            foreach ($faqs as $index => [$question, $answer]) {
                $tour->faqs()->create(compact('question', 'answer') + ['sort_order' => $index + 1]);
            }
        });
    }
}
