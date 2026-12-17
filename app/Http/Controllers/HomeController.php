<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\HeroSlide;
use App\Models\Testimonial;
use App\Models\Partner;
use App\Support\HomePhotoCollage;
use App\Support\InstagramFeed;
use App\Support\TransferPricing;
use App\Support\ZanzibarPricing;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const TITLE = 'Zanzibar Tours & Tanzania Safaris | Coast Rider';
    private const DESCRIPTION = 'Explore Zanzibar tours, Tanzania safaris and private transfers with Coast Rider, a local travel team in Zanzibar.';

    public function __invoke(InstagramFeed $instagram, HomePhotoCollage $collage, TransferPricing $transfers): Response
    {
        $tours = Tour::query()
            ->published()
            ->whereNotIn('experience_type', ['safari', 'kilimanjaro'])
            ->with('category:id,name,slug')
            ->where('is_featured', true)
            ->orderBy('sort_order')->orderBy('id')
            ->limit(6)
            ->get();

        $hero = HeroSlide::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->first();

        return Inertia::render('Home', [
            'meta' => ['title' => self::TITLE, 'description' => self::DESCRIPTION],
            'instagramPosts' => $instagram->posts(),
            'hero' => $hero ? [
                'image' => $hero->image_path,
                'imageAlt' => $hero->image_alt ?: $hero->title,
                'imagePosition' => $hero->image_position,
            ] : null,
            'tours' => $tours->map(fn (Tour $tour): array => $this->tourCard($tour)),
            'safaris' => Tour::query()
                ->published()
                ->where('experience_type', 'safari')
                ->with('category:id,name,slug')
                ->orderByDesc('is_popular')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->limit(3)
                ->get()
                ->map(fn (Tour $tour): array => [
                    ...$this->tourCard($tour),
                    'safariSummary' => ['showInPopular' => false],
                ]),
            'featuredTransfers' => $transfers->catalogue()
                ->filter(fn ($route) => $route->route_type === 'arrival' && $route->is_featured)
                ->take(3)->map(fn ($route) => $transfers->card($route))->values(),
            'experiencePhotos' => $collage->publicPhotos(),
            'testimonials' => Testimonial::query()
                ->where('status', 'approved')
                ->orderByDesc('is_featured')
                ->latest('approved_at')
                ->limit(6)
                ->get()
                ->map(fn (Testimonial $item): array => [
                    'name' => $item->name,
                    'country' => $item->country,
                    'tourName' => $item->tour_name,
                    'rating' => $item->rating,
                    'content' => $item->content,
                ]),
            'partners' => Partner::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (Partner $partner): array => ['name'=>$partner->name,'icon'=>$partner->icon,'url'=>$partner->url]),
        ])->withViewData(['pageTitle' => self::TITLE, 'pageDescription' => self::DESCRIPTION]);
    }

    private function tourCard(Tour $tour): array
    {
        return [
            'slug' => $tour->slug,
            'title' => $tour->title,
            'description' => $tour->excerpt,
            'duration' => $tour->duration,
            'location' => $tour->location,
            'rating' => (float) $tour->rating,
            'reviewsCount' => $tour->reviews_count,
            'price' => $tour->experience_type === 'safari' ? $tour->safariStartingPrice() : (float) $tour->price,
            'currency' => $tour->currency,
            'groupCapacity' => $tour->pricing_unit === 'group' ? ($tour->zanzibar_pricing['max_guests'] ?? null) : null,
            'adultMinimum' => $tour->zanzibar_pricing ? ZanzibarPricing::starting($tour->zanzibar_pricing)['adult_minimum'] : null,
            'pricingUnit' => $tour->usesZanzibarQuotation() ? $tour->pricing_unit : null,
            'image' => $tour->cover_image_path ?: '/images/experiences/hero-zanzibar.webp',
            'category' => $tour->category?->name,
            'experienceType' => $tour->experience_type,
            'minimumAge' => $tour->minimum_age,
            'difficulty' => $tour->difficulty,
            'pricing' => [
                'perAdultRates' => $tour->per_adult_rates,
                'fixedGroupGuestLimit' => $tour->fixedGroupGuestLimit(),
                'sharedAvailable' => $tour->shared_available,
                'privateAvailable' => $tour->private_available,
            ],
        ];
    }
}
