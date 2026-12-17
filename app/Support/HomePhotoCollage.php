<?php

namespace App\Support;

use App\Models\HomeContentItem;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HomePhotoCollage
{
    public const SECTION = 'photo_collage';

    private const LEGACY_SLUGS = [
        'serengeti-fly-in-safari-zanzibar' => 'serengeti-ngorongoro-four-day-safari',
        'mnemba-atoll-snorkeling-dolphin-watching' => 'mnemba-island',
        'stone-town-guided-walking-tour' => 'stone-town-tour',
        'jozani-forest-guided-tour' => 'jozani-forest',
        'zanzibar-sunset-dhow-cruise' => 'sunset-dhow-cruise',
    ];

    public function photos(): Builder
    {
        return HomeContentItem::query()->where('section', self::SECTION)->orderBy('sort_order')->orderBy('id');
    }

    public function tours(): Builder
    {
        return Tour::query()->published()->whereIn('experience_type', ['zanzibar_tour', 'water_sport', 'safari']);
    }

    public function linkedTour(HomeContentItem $photo, Collection $tours): ?Tour
    {
        if ($photo->tour_id !== null) {
            return $tours->firstWhere('id', $photo->tour_id);
        }

        $key = $photo->meta;
        if (! $key) {
            return null;
        }

        return $tours->firstWhere('zanzibar_package_key', $key)
            ?? $tours->firstWhere('safari_package_key', $key)
            ?? $tours->firstWhere('slug', $key)
            ?? $tours->firstWhere('slug', self::LEGACY_SLUGS[$key] ?? $key);
    }

    public function publicPhotos(): array
    {
        $photos = $this->photos()->where('is_active', true)->get();
        if ($photos->isEmpty()) {
            return [];
        }

        $keys = $photos->pluck('meta')->filter()->all();
        $slugs = [...$keys, ...array_values(array_intersect_key(self::LEGACY_SLUGS, array_flip($keys)))];
        $tours = $this->tours()
            ->where(fn ($query) => $query->whereIn('id', $photos->pluck('tour_id')->filter())
                ->orWhereIn('slug', $slugs)->orWhereIn('zanzibar_package_key', $keys)->orWhereIn('safari_package_key', $keys))
            ->get(['id', 'slug', 'experience_type', 'zanzibar_package_key', 'safari_package_key']);

        $items = [];
        foreach ($photos as $photo) {
            $tour = $this->linkedTour($photo, $tours);
            if ($tour && $photo->image_path) {
                $items[] = [
                    'id' => $photo->id,
                    'label' => $photo->title,
                    'image' => $photo->image_path,
                    'href' => route($tour->experience_type === 'safari' ? 'safaris.show' : 'tours.show', $tour->slug, false),
                ];
            }
        }

        return $items;
    }
}
