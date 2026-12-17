<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Support\ZanzibarPricing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TourController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->catalogue($request);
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

    private function catalogue(Request $request): Response
    {
        $title = 'Explore Zanzibar Experiences';
        $description = 'Discover Zanzibar’s rich culture, beautiful landscapes and unforgettable island experiences.';
        $category = $request->string('category')->trim()->toString();
        $search = mb_substr($request->string('q')->trim()->toString(), 0, 100);
        $type = $request->string('type')->toString();
        $type = in_array($type, ['zanzibar_tour', 'water_sport'], true) ? $type : '';
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, ['recommended', 'price_low', 'price_high', 'name', 'duration'], true) ? $sort : 'recommended';

        $query = Tour::query()
            ->published()
            ->whereNotIn('experience_type', ['safari', 'kilimanjaro'])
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
            ->when($type, fn ($builder) => $builder->where('experience_type', $type));

        match ($sort) {
            'price_low' => $query->orderByRaw('price = 0')->orderBy('price')->orderBy('sort_order'),
            'duration' => $query->orderByRaw('CAST(duration AS UNSIGNED) = 0')->orderByRaw('CAST(duration AS UNSIGNED)')->orderBy('sort_order'),
            'price_high' => $query->orderByDesc('price')->orderBy('sort_order'),
            'name' => $query->orderBy('title'),
            default => $query->orderBy('sort_order'),
        };

        $tours = $query->orderBy('id')->paginate(15)->withQueryString()->through(fn (Tour $tour): array => $this->tourCard($tour));

        return Inertia::render('Tours/Index', [
            'tours' => $tours,
            'categories' => TourCategory::query()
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
            'pageTitle' => $title,
            'pageDescription' => $description,
        ])->withViewData(['pageTitle' => 'Zanzibar Tours | Coast Rider', 'pageDescription' => $description]);
    }

    public function finder(Request $request): Response|JsonResponse
    {
        $query = $request->query('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $matches = Tour::query()->published()
            ->whereIn('experience_type', ['zanzibar_tour', 'water_sport', 'safari'])
            ->with('category:id,name,slug');

        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $matches->whereAny(['title', 'location', 'excerpt', 'departure_location'], 'like', "%{$word}%");
        }

        $matches->orderByDesc('is_popular')->orderBy('sort_order')->orderBy('id');

        if ($request->expectsJson()) {
            return response()->json($search === '' ? [] : $matches->limit(5)
                ->get(['slug', 'title', 'location', 'experience_type'])
                ->map(fn (Tour $tour): array => [
                    'title' => $tour->title,
                    'location' => $tour->location,
                    'safari' => $tour->experience_type === 'safari',
                    'url' => ($tour->experience_type === 'safari' ? '/safaris/' : '/tours/').$tour->slug,
                ]))->header('Vary', 'Accept');
        }

        return Inertia::render('TourFinder', [
            'search' => $search,
            'tours' => $matches->paginate(12)->withQueryString()->through(fn (Tour $tour): array => $this->tourCard($tour)),
        ])->withViewData(['pageTitle' => 'Find a Trip | Coast Rider', 'robots' => 'noindex,follow']);
    }

    public function show(Tour $tour): Response|RedirectResponse
    {
        if (! $tour->is_published && in_array($tour->experience_type, ['zanzibar_tour', 'water_sport'], true)) {
            $replacement = match ($tour->slug) {
                'mnemba-island' => 'mnemba-atoll-snorkeling-dolphin-watching',
                'safari-blue' => 'menai-bay-dhow-adventure',
                'prison-island-nakupenda' => 'prison-island-and-nakupenda-sandbank',
                'prison-island' => 'prison-island-tour',
                'nakupenda-sandbank' => 'nakupenda-sandbank-tour',
                'stone-town-tour' => 'stone-town-guided-walking-tour',
                'spice-tour' => 'zanzibar-spice-farm-tour',
                'jozani-forest' => 'jozani-forest-guided-tour',
                'spice-prison-stone-town' => 'stone-town-spice-farm-prison-island',
                'sunset-dhow-cruise' => 'zanzibar-sunset-dhow-cruise',
                'zanzibar-village-atv' => 'zanzibar-quad-bike-adventure',
                default => null,
            };
            $updated = match ($tour->slug) {
                'safari-blue', 'menai-bay-dhow-adventure' => 'menai-bay-dhow-day-adventure',
                'prison-island', 'prison-island-tour' => 'prison-island-half-day-tour',
                'stone-town-tour', 'stone-town-guided-walking-tour' => 'historic-stone-town-tour',
                'spice-tour', 'zanzibar-spice-farm-tour' => 'spice-delight-tour',
                'jozani-forest', 'jozani-forest-guided-tour' => 'jozani-forest-national-park',
                'private-sunset-dinner-cruise' => 'private-sunset-dinner-dhow-cruise',
                'design-your-day-private-tour' => 'design-your-day-zanzibar-private-tour',
                default => null,
            };
            foreach (array_filter([$updated, $replacement]) as $key) {
                $target = Tour::query()->published()->where('zanzibar_package_key', $key)->first();
                if ($target) {
                    return to_route('tours.show', $target, 301);
                }
            }
            if ($tour->archived_at) {
                return redirect('/tours');
            }
        }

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

    private function detail(Tour $tour): Response
    {

        $tour->load(['category:id,name,slug', 'highlights', 'inclusions', 'itineraryItems', 'images', 'faqs']);

        $isSafari = $tour->experience_type === 'safari';
        $zanzibar = $tour->usesZanzibarQuotation();
        $related = $isSafari ? $this->relatedSafaris($tour) : $this->relatedTours($tour);

        return Inertia::render($isSafari || $zanzibar ? 'Safaris/Show' : 'Tours/Show', [
            'zanzibar' => $zanzibar,
            'pricingPolicy' => $zanzibar ? ZanzibarPricing::publicPolicy($tour) : null,
            'safariRates' => $isSafari ? $tour->safariRates() : [],
            'imageCredits' => $zanzibar ? $this->zanzibarImageCredits($tour) : [],
            'tour' => [
                ...$this->tourCard($tour),
                ...($isSafari || $zanzibar ? ['imageAlt' => $this->safariCoverDescription($tour->cover_image_path)] : []),
                'meetingLocation' => $tour->meeting_location,
                'importantInformation' => ZanzibarPricing::includesTransport($tour)
                    ? str_replace('Confirm the itinerary, hotel transportation, any listed meal and admission fees in your quotation.', 'Confirm pickup time and any listed meal in your quotation.', $tour->important_information ?? '')
                    : $tour->important_information,
                'fullDescription' => $tour->description,
                'pickupDetails' => $tour->pickup_details,
                'metaTitle' => $tour->meta_title,
                'metaDescription' => $tour->meta_description,
                'highlights' => $tour->highlights->pluck('label'),
                'included' => $tour->inclusions->where('is_included', true)->pluck('label')
                    ->merge(ZanzibarPricing::includesTransport($tour) ? ZanzibarPricing::INCLUDED_SERVICES : [])->unique()->values(),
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
        ])->withViewData($isSafari || $zanzibar ? [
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

    private function zanzibarImageCredits(Tour $tour): array
    {
        $paths = $tour->images->pluck('path')->push($tour->cover_image_path)->unique();
        $manifests = [];
        $credits = [];
        foreach ($paths as $path) {
            if (! $path || ! preg_match('~^/images/tours/([a-z0-9-]+)/((?:gallery/)?[a-z0-9-]+\.webp)$~', $path, $parts)) {
                continue;
            }
            [, $directory, $file] = $parts;
            $manifest = public_path("images/tours/{$directory}/CREDITS.json");
            $manifests[$directory] ??= is_file($manifest) ? json_decode(file_get_contents($manifest), true) ?? [] : [];
            $credit = collect($manifests[$directory])->firstWhere('file', $file);
            if ($credit) {
                $credits[] = array_replace($credit, ['file' => "{$directory}/{$file}"]);
            }
        }

        return $credits;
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
            ->whereNotIn('experience_type', ['safari', 'kilimanjaro'])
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
                    ->whereNotIn('experience_type', ['safari', 'kilimanjaro'])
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
            'groupCapacity' => $tour->pricing_unit === 'group' ? ($tour->zanzibar_pricing['max_guests'] ?? null) : null,
            'adultMinimum' => $tour->zanzibar_pricing ? ZanzibarPricing::starting($tour->zanzibar_pricing)['adult_minimum'] : null,
            'pricingUnit' => $tour->usesZanzibarQuotation() ? $tour->pricing_unit : null,
            'safariType' => $tour->safari_type,
            'rating' => (float) $tour->rating,
            'reviewsCount' => $tour->reviews_count,
            'price' => $tour->experience_type === 'safari' ? $tour->safariStartingPrice() : (float) $tour->price,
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
