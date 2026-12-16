<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TourController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->catalogue($request, false);
    }

    public function safaris(Request $request): Response
    {
        $departure = $request->query('departure');
        $departure = in_array($departure, ['Zanzibar', 'Arusha'], true) ? $departure : null;
        $title = 'Explore Tanzania Safaris';
        $description = "Discover Africa's extraordinary wildlife and unforgettable landscapes.";

        $tours = Tour::query()->published()->where('experience_type', 'safari')
            ->when($departure, fn ($query) => $query->where('departure_location', $departure))
            ->with('category:id,name,slug')
            ->orderBy('sort_order')->orderBy('id')
            ->get()->map(fn (Tour $tour): array => $this->tourCard($tour));

        return Inertia::render('Safaris/Index', compact('tours', 'departure', 'title', 'description'))
            ->withViewData(['pageTitle' => $title.' | Coast Rider', 'pageDescription' => $description]);
    }

    public function kilimanjaro(Request $request): Response
    {
        return $this->catalogue($request, false, true);
    }

    private function catalogue(Request $request, bool $safaris, bool $kilimanjaro = false): Response
    {
        $settings = SiteSetting::publicValues();
        $category = ($safaris || $kilimanjaro) ? '' : $request->string('category')->trim()->toString();
        $search = mb_substr($request->string('q')->trim()->toString(), 0, 100);
        $type = $safaris ? 'safari' : $request->string('type')->toString();
        $type = ! $kilimanjaro && in_array($type, ['zanzibar_tour', 'water_sport'], true) ? $type : '';
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, ['recommended', 'price_low', 'price_high', 'name'], true) ? $sort : 'recommended';

        $query = Tour::query()
            ->published()
            ->when($safaris, fn ($builder) => $builder->where('experience_type', 'safari'))
            ->when($kilimanjaro, fn ($builder) => $builder->where('experience_type', 'kilimanjaro'))
            ->unless($safaris || $kilimanjaro, fn ($builder) => $builder->whereNotIn('experience_type', ['safari', 'kilimanjaro']))
            ->with('category:id,name,slug')
            ->when($category, fn ($builder) => $builder->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $category),
            ))
            ->when($search, fn ($builder) => $builder->where(function ($searchQuery) use ($search): void {
                $searchQuery
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            }))
            ->when($type && ! $safaris, fn ($builder) => $builder->where('experience_type', $type));

        match ($sort) {
            'price_low' => $query->orderByRaw('price = 0')->orderBy('price')->orderBy('sort_order'),
            'price_high' => $query->orderByDesc('price')->orderBy('sort_order'),
            'name' => $query->orderBy('title'),
            default => $query->orderByDesc('is_popular')->orderBy('sort_order'),
        };

        $tours = $query->paginate(9)->withQueryString()->through(fn (Tour $tour): array => $this->tourCard($tour));

        return Inertia::render('Tours/Index', [
            'tours' => $tours,
            'categories' => ($safaris || $kilimanjaro) ? [] : TourCategory::query()
                ->where('is_active', true)
                ->where('slug', '!=', 'tanzania-safaris')
                ->whereHas('tours', fn ($builder) => $builder->published()->whereNotIn('experience_type', ['safari', 'kilimanjaro']))
                ->orderBy('sort_order')
                ->get(['name', 'slug']),
            'filters' => [
                'q' => $search,
                'category' => $category ?: null,
                'type' => $type ?: null,
                'sort' => $sort,
            ],
            'isSafari' => $safaris,
            'isKilimanjaro' => $kilimanjaro,
            'basePath' => $kilimanjaro ? '/kilimanjaro' : ($safaris ? '/safaris' : '/tours'),
            'eyebrow' => $kilimanjaro ? 'Mount Kilimanjaro' : ($safaris ? ($settings['safaris_eyebrow'] ?? 'Mainland Tanzania') : ($settings['tours_eyebrow'] ?? 'Explore Zanzibar')),
            'pageTitle' => $kilimanjaro ? 'Kilimanjaro Treks' : ($safaris ? ($settings['safaris_title'] ?? 'Safari journeys planned around you') : ($settings['tours_title'] ?? 'Tours designed around unforgettable moments')),
            'pageDescription' => $kilimanjaro ? 'Explore guided hikes and treks on Mount Kilimanjaro.' : ($safaris
                ? ($settings['safaris_description'] ?? 'Tell us your dates, preferred parks and travel style. Our team will help shape the right mainland safari package.')
                : ($settings['tours_description'] ?? 'Choose an island, cultural, nature or water experience and book directly with our local team.')),
        ]);
    }

    public function finder(): Response
    {
        return Inertia::render('TourFinder', [
            'tours' => Tour::query()
                ->published()
                ->with('category:id,name,slug')
                ->orderByDesc('is_popular')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Tour $tour): array => $this->tourCard($tour)),
        ]);
    }

    public function show(Tour $tour): Response
    {
        abort_unless($tour->is_published && ! in_array($tour->experience_type, ['safari', 'kilimanjaro'], true), 404);

        return $this->detail($tour);
    }

    public function showSafari(string $tour): Response|RedirectResponse
    {
        $safari = Tour::query()->published()->where('experience_type', 'safari')->where('slug', $tour)->first();
        if ($safari) {
            return $this->detail($safari);
        }

        $replacement = match ($tour) {
            'mikumi-day-safari-from-zanzibar', 'mikumi-day-safari' => 'mikumi-day-safari-zanzibar',
            'mikumi-two-day-safari' => 'mikumi-safari-zanzibar',
            'nyerere-day-safari' => 'nyerere-day-safari-zanzibar',
            'nyerere-two-day-safari', 'nyerere-two-day-one-drive', 'nyerere-two-day-two-drives' => 'nyerere-safari-zanzibar',
            'serengeti-ngorongoro-four-day-safari' => 'serengeti-ngorongoro-safari-arusha',
            'northern-circuit-safari' => 'tanzania-budget-safari-arusha',
            default => null,
        };

        $target = Tour::query()->published()->where('experience_type', 'safari')
            ->where('safari_package_key', $replacement ?? $tour)->firstOrFail();

        return redirect()->route('safaris.show', $target, 301);
    }

    public function showKilimanjaro(Tour $tour): Response
    {
        abort_unless($tour->is_published && $tour->experience_type === 'kilimanjaro', 404);

        return $this->detail($tour);
    }

    private function detail(Tour $tour): Response
    {

        $tour->load(['category:id,name,slug', 'highlights', 'inclusions', 'itineraryItems', 'images', 'faqs']);

        $isSafari = $tour->experience_type === 'safari';
        $related = $isSafari ? $this->relatedSafaris($tour) : $this->relatedTours($tour);

        return Inertia::render($isSafari ? 'Safaris/Show' : 'Tours/Show', [
            'tour' => [
                ...$this->tourCard($tour),
                ...($isSafari ? ['imageAlt' => $this->safariCoverDescription($tour->cover_image_path)] : []),
                'fullDescription' => $tour->description,
                'pickupDetails' => $tour->pickup_details,
                'metaTitle' => $tour->meta_title,
                'metaDescription' => $tour->meta_description,
                'highlights' => $tour->highlights->pluck('label'),
                'included' => $tour->inclusions->where('is_included', true)->pluck('label')->values(),
                'notIncluded' => $tour->inclusions->where('is_included', false)->pluck('label')->values(),
                'itinerary' => $tour->itineraryItems->map(fn ($item): array => [
                    'time' => $item->time_label,
                    'title' => $item->title,
                    'description' => $item->description,
                ]),
                'images' => $tour->images->map(fn ($image): array => [
                    'path' => $image->path,
                    'alt' => $image->alt_text ?: $tour->title,
                ]),
                'faqs' => $tour->faqs->map(fn ($faq): array => [
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ]),
            ],
            'relatedTours' => $related->map(fn (Tour $item): array => $this->tourCard($item)),
        ])->withViewData($isSafari ? [
            'pageTitle' => ($tour->meta_title ?: $tour->title).' | Coast Rider',
            'pageDescription' => $tour->meta_description ?: $tour->excerpt,
        ] : []);
    }

    private function relatedSafaris(Tour $tour): Collection
    {
        return Tour::query()->published()->where('experience_type', 'safari')
            ->whereKeyNot($tour->id)
            ->when($tour->departure_location, fn ($query, $departure) => $query
                ->orderByRaw('CASE WHEN departure_location = ? THEN 0 ELSE 1 END', [$departure]))
            ->when($tour->safari_type, fn ($query, $type) => $query
                ->orderByRaw('CASE WHEN safari_type = ? THEN 0 ELSE 1 END', [$type]))
            ->orderByRaw('CASE WHEN location = ? THEN 0 ELSE 1 END', [$tour->location])
            ->orderBy('sort_order')->orderBy('id')
            ->with('category:id,name,slug')->limit(3)->get();
    }

    private function safariCoverDescription(?string $path): ?string
    {
        if (! $path || ! preg_match('~^/images/tours/([a-z0-9-]+)/((?:gallery/)?[a-z0-9-]+\.webp)$~', $path, $parts)) {
            return null;
        }

        $credits = public_path('images/tours/'.$parts[1].'/CREDITS.json');
        if (! is_file($credits)) {
            return null;
        }

        return collect(json_decode(file_get_contents($credits), true))->firstWhere('file', $parts[2])['description'] ?? null;
    }

    private function relatedTours(Tour $tour): Collection
    {
        $related = Tour::query()
            ->published()
            ->when($tour->experience_type === 'kilimanjaro',
                    fn ($query) => $query->where('experience_type', 'kilimanjaro'),
                    fn ($query) => $query->whereNotIn('experience_type', ['safari', 'kilimanjaro']))
            ->whereKeyNot($tour->id)
            ->where('tour_category_id', $tour->tour_category_id)
            ->with('category:id,name,slug')
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        if ($related->count() < 3) {
            $related = $related->concat(
                Tour::query()
                    ->published()
                    ->when($tour->experience_type === 'kilimanjaro',
                    fn ($query) => $query->where('experience_type', 'kilimanjaro'),
                    fn ($query) => $query->whereNotIn('experience_type', ['safari', 'kilimanjaro']))
                    ->whereKeyNot($tour->id)
                    ->whereNotIn('id', $related->modelKeys())
                    ->with('category:id,name,slug')
                    ->orderBy('sort_order')
                    ->limit(3 - $related->count())
                    ->get(),
            );
        }
        return $related;
    }

    private function tourCard(Tour $tour): array
    {
        return [
            'slug' => $tour->slug,
            'title' => $tour->title,
            'description' => $tour->excerpt,
            'duration' => $tour->duration,
            'location' => $tour->location,
            'departure' => $tour->departure_location,
            'safariType' => $tour->safari_type,
            'rating' => (float) $tour->rating,
            'reviewsCount' => $tour->reviews_count,
            'price' => (float) $tour->price,
            'currency' => $tour->currency,
            'image' => $tour->cover_image_path ?: '/images/experiences/hero-zanzibar.webp',
            'category' => $tour->category?->name,
            'experienceType' => $tour->experience_type,
            'minimumAge' => $tour->minimum_age,
            'difficulty' => $tour->difficulty,
            'pricing' => [
                'sharedAvailable' => $tour->shared_available,
                'sharedAdultPrice' => $tour->shared_adult_price !== null ? (float) $tour->shared_adult_price : ($tour->price > 0 ? (float) $tour->price : null),
                'sharedGroupAdultPrice' => $tour->shared_group_adult_price !== null ? (float) $tour->shared_group_adult_price : null,
                'sharedChildPrice' => $tour->shared_child_price !== null ? (float) $tour->shared_child_price : null,
                'sharedInfantPrice' => $tour->shared_infant_price !== null ? (float) $tour->shared_infant_price : null,
                'privateAvailable' => $tour->private_available,
                'privateTiers' => [
                    ['min' => 1, 'max' => 2, 'price' => $tour->private_1_2_price !== null ? (float) $tour->private_1_2_price : null],
                    ['min' => 3, 'max' => 4, 'price' => $tour->private_3_4_price !== null ? (float) $tour->private_3_4_price : null],
                    ['min' => 5, 'max' => 6, 'price' => $tour->private_5_6_price !== null ? (float) $tour->private_5_6_price : null],
                    ['min' => 7, 'max' => 10, 'price' => $tour->private_7_10_price !== null ? (float) $tour->private_7_10_price : null],
                ],
                'privateChildSupplement' => $tour->private_child_supplement !== null ? (float) $tour->private_child_supplement : null,
                'largeGroupQuote' => $tour->large_group_quote,
                'perAdultRates' => $tour->per_adult_rates,
                'fixedGroupGuestLimit' => $tour->fixedGroupGuestLimit(),
            ],
        ];
    }
}
