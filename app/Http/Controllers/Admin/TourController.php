<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTourRequest;
use App\Support\ZanzibarPricing;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Support\WebImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TourController extends Controller
{
    public function index(Request $request): Response
    {
        $catalogue = $request->string('type')->toString();
        $catalogue = in_array($catalogue, ['tour', 'safari'], true) ? $catalogue : 'tour';

        $query = Tour::query()->with('category:id,name');
        $catalogue === 'safari'
            ? $query->where('experience_type', 'safari')
            : $query->where('experience_type', '!=', 'safari');

        return Inertia::render('Admin/Tours/Index', [
            'catalogue' => $catalogue,
            'tours' => $query
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Tour $tour): array => [
                    'slug' => $tour->slug,
                    'title' => $tour->title,
                    'category' => $tour->category->name,
                    'type' => $tour->experience_type,
                    'image' => $tour->cover_image_path ?: '/images/experiences/hero-zanzibar.webp',
                    'duration' => $tour->duration,
                    'location' => $tour->location,
                    'price' => (float) $tour->price,
                    'currency' => $tour->currency,
                    'isPublished' => $tour->is_published,
                    'archived' => $tour->archived_at !== null,
                    'isPopular' => $tour->is_popular,
                ]),
        ]);
    }

    public function edit(Tour $tour): Response
    {
        $tour->load(['highlights', 'inclusions', 'itineraryItems', 'images', 'faqs']);

        return Inertia::render('Admin/Tours/Edit', [
            'tour' => [
                'id' => $tour->id,
                'tour_category_id' => $tour->tour_category_id,
                'experience_type' => $tour->experience_type,
                'title' => $tour->title,
                'slug' => $tour->slug,
                'excerpt' => $tour->excerpt,
                'description' => $tour->description,
                'duration' => $tour->duration,
                'location' => $tour->location,
                'price' => (float) $tour->price,
                'shared_available' => $tour->shared_available,
                'shared_adult_price' => $tour->experience_type === 'safari'
                    ? ($tour->safariRates()['shared'] ?? null)
                    : ($tour->shared_adult_price !== null ? (float) $tour->shared_adult_price : ($tour->price > 0 ? (float) $tour->price : null)),
                'safari_private_price' => $tour->safari_private_price !== null ? (float) $tour->safari_private_price : null,
                'shared_group_adult_price' => $tour->shared_group_adult_price !== null ? (float) $tour->shared_group_adult_price : null,
                'shared_child_price' => $tour->shared_child_price !== null ? (float) $tour->shared_child_price : null,
                'shared_infant_price' => $tour->shared_infant_price !== null ? (float) $tour->shared_infant_price : null,
                'private_available' => $tour->private_available,
                'private_1_2_price' => $tour->private_1_2_price !== null ? (float) $tour->private_1_2_price : null,
                'private_3_4_price' => $tour->private_3_4_price !== null ? (float) $tour->private_3_4_price : null,
                'private_5_6_price' => $tour->private_5_6_price !== null ? (float) $tour->private_5_6_price : null,
                'private_7_10_price' => $tour->private_7_10_price !== null ? (float) $tour->private_7_10_price : null,
                'private_child_supplement' => $tour->private_child_supplement !== null ? (float) $tour->private_child_supplement : null,
                'large_group_quote' => $tour->large_group_quote,
                'currency' => $tour->currency,
                'minimum_age' => $tour->minimum_age,
                'difficulty' => $tour->difficulty,
                'pickup_details' => $tour->pickup_details,
                'departure_location' => $tour->departure_location,
                'safari_type' => $tour->safari_type,
                'pricing_unit' => $tour->pricing_unit,
                'zanzibar_pricing' => $tour->zanzibar_pricing,
                'sort_order' => $tour->sort_order,
                'catalogue_status' => $tour->archived_at ? 'archived' : ($tour->is_published ? 'active' : 'draft'),
                'meeting_location' => $tour->meeting_location,
                'important_information' => $tour->important_information,
                'meta_title' => $tour->meta_title,
                'meta_description' => $tour->meta_description,
                'cover_image_path' => $tour->cover_image_path,
                'is_featured' => $tour->is_featured,
                'is_popular' => $tour->is_popular,
                'is_published' => $tour->is_published,
                'highlights' => $tour->highlights->pluck('label'),
                'included' => $tour->inclusions->where('is_included', true)->pluck('label')->values(),
                'not_included' => $tour->inclusions->where('is_included', false)->pluck('label')->values(),
                'itinerary' => $tour->itineraryItems->map(fn ($item): array => [
                    'time' => $item->time_label,
                    'title' => $item->title,
                    'description' => $item->description,
                ]),
                'faqs' => $tour->faqs->map(fn ($faq): array => [
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ]),
                'images' => $tour->images->map(fn ($image): array => [
                    'id' => $image->id,
                    'path' => $image->path,
                    'alt_text' => $image->alt_text,
                    'sort_order' => $image->sort_order,
                ]),
            ],
            'canManagePricing' => request()->user()->can('manage-bookings'),
            'transferAreas' => array_key_exists('pickup_zones', $tour->zanzibar_pricing ?? []) ? ZanzibarPricing::ZONES : ZanzibarPricing::AREAS,
            'hasBookingHistory' => $tour->experience_type === 'safari' && $tour->bookings()->withTrashed()->exists(),
            'categories' => TourCategory::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhereKey($tour->tour_category_id))
                ->orderBy('sort_order')
                ->get(['id', 'name']),
        ]);
    }

    public function duplicateSafari(Tour $tour): RedirectResponse
    {
        $uploads = [];

        try {
            $draft = DB::transaction(function () use ($tour, &$uploads): Tour {
                $source = Tour::query()
                    ->where('experience_type', 'safari')
                    ->lockForUpdate()
                    ->findOrFail($tour->getKey());
                $source->load(['highlights', 'inclusions', 'itineraryItems', 'images', 'faqs']);

                $draft = $source->replicate([
                    'safari_package_key', 'zanzibar_package_key', 'safari_child_price',
                    'archived_at', 'rating', 'reviews_count',
                ]);
                $draft->unsetRelations();
                $draft->fill([
                    'title' => Str::substr($source->title, 0, 153).' (Copy)',
                    'slug' => Str::substr($source->slug, 0, 148).'-copy-'.Str::lower((string) Str::ulid()),
                    'is_published' => false,
                    'is_featured' => false,
                    'is_popular' => false,
                    'sort_order' => ((int) Tour::query()->max('sort_order')) + 1,
                ])->save();

                $directory = "tours/{$draft->id}";
                $cover = $this->copySafariImage($source->cover_image_path, $directory, $uploads);
                $draft->update(['cover_image_path' => $cover]);

                foreach (['highlights', 'inclusions', 'itineraryItems', 'faqs'] as $relation) {
                    foreach ($source->{$relation} as $item) {
                        $draft->{$relation}()->save($item->replicate());
                    }
                }

                foreach ($source->images as $image) {
                    $draft->images()->create([
                        'path' => $this->copySafariImage($image->path, $directory.'/gallery', $uploads),
                        'alt_text' => $image->alt_text,
                        'sort_order' => $image->sort_order,
                    ]);
                }

                return $draft;
            });
        } catch (Throwable $error) {
            if ($uploads) {
                Storage::disk('public')->delete($uploads);
            }
            throw $error;
        }

        return to_route('admin.tours.edit', $draft)->with('success', 'Safari duplicated as a draft. Update its name and details before publishing.');
    }

    private function copySafariImage(string $path, string $directory, array &$uploads): string
    {
        if (! Str::startsWith($path, '/storage/')) {
            return $path;
        }

        $source = Str::after($path, '/storage/');
        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $destination = $directory.'/'.Str::uuid().($extension === '' ? '' : '.'.$extension);
        $uploads[] = $destination;

        if (! Storage::disk('public')->copy($source, $destination)) {
            throw ValidationException::withMessages(['duplicateSafari' => 'An uploaded image could not be copied. Check the Safari’s images and try again.']);
        }

        return '/storage/'.$destination;
    }

    public function destroySafari(Tour $tour): RedirectResponse
    {
        return DB::transaction(function () use ($tour): RedirectResponse {
            $safari = Tour::query()
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->findOrFail($tour->getKey());

            if ($safari->bookings()->withTrashed()->exists()) {
                return back()->withErrors([
                    'deleteSafari' => 'This safari has booking history. Unpublish it to remove it from the website.',
                ]);
            }

            $safari->delete();

            return to_route('admin.tours.index', ['type' => 'safari'])->with('success', 'Safari deleted.');
        });
    }

    public function create(Request $request): Response
    {
        $defaultType = $request->string('type')->toString() === 'safari' ? 'safari' : 'zanzibar_tour';
        $categories = TourCategory::query()
            ->where('is_active', true)
            ->when($defaultType !== 'safari', fn ($query) => $query->where('slug', '!=', 'tanzania-safaris'))
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Admin/Tours/Create', [
            'categories' => $categories->map->only(['id', 'name']),
            'defaultType' => $defaultType,
            'defaultCategoryId' => $defaultType === 'safari'
                ? $categories->firstWhere('slug', 'tanzania-safaris')?->id
                : $categories->first()?->id,
        ]);
    }

    public function store(UpdateTourRequest $request, WebImageStorage $images): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image', 'operator_verified']);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_published'] = $request->boolean('is_published');
        $data['minimum_age'] ??= 0;
        $data['difficulty'] ??= 'Easy';
        $data = $this->normalisePricing($request, $data);
        $data['sort_order'] ??= ((int) Tour::query()->max('sort_order')) + 1;
        $data['cover_image_path'] = $data['experience_type'] === 'safari'
            ? '/images/experiences/assad-hero-safari.webp'
            : '/images/experiences/hero-zanzibar.webp';

        $path = null;
        try {
            $tour = DB::transaction(function () use ($request, $images, $data, &$path): Tour {
                $tour = Tour::query()->create($data);

                if ($request->hasFile('cover_image')) {
                    $path = $images->store($request->file('cover_image'), "tours/{$tour->id}");
                    $tour->update(['cover_image_path' => '/storage/'.$path]);
                }

                return $tour;
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }

        return to_route('admin.tours.edit', $tour)->with('success', 'Tour created. You can now add highlights, itinerary and gallery images.');
    }

    public function update(UpdateTourRequest $request, Tour $tour, WebImageStorage $images): RedirectResponse
    {
        $data = $request->safe()->except(['cover_image', 'operator_verified']);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_published'] = $request->boolean('is_published');
        $data['minimum_age'] ??= 0;
        $data['difficulty'] ??= 'Easy';
        $data = $this->normalisePricing($request, $data);

        $path = $request->hasFile('cover_image')
            ? $images->store($request->file('cover_image'), "tours/{$tour->id}")
            : null;

        try {
            [$updatedTour, $oldPath, $pricingChanged] = DB::transaction(function () use ($tour, $data, $path, $request): array {
                $current = Tour::query()->lockForUpdate()->findOrFail($tour->id);
                $oldPath = $current->cover_image_path;
                if ($current->zanzibar_pricing && ! $request->user()->can('manage-bookings')) {
                    $data = array_diff_key($data, array_flip(['price', 'currency', 'pricing_unit', 'experience_type', 'is_published', 'sort_order', 'archived_at']));
                }
                if ($current->zanzibar_pricing && ! array_key_exists('zanzibar_pricing', $data)) {
                    unset($data['price'], $data['pricing_unit']);
                }
                $pricingChanged = isset($data['zanzibar_pricing']) && $current->zanzibar_pricing !== $data['zanzibar_pricing'];
                $current->update($path ? $data + ['cover_image_path' => '/storage/'.$path] : $data);

                return [$current, $path ? $oldPath : null, $pricingChanged];
            }, 3);
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }

        if ($oldPath && Str::startsWith($oldPath, "/storage/tours/{$tour->id}/")) {
            Storage::disk('public')->delete(Str::after($oldPath, '/storage/'));
        }

        if ($pricingChanged) {
            Log::notice('Zanzibar catalogue pricing updated', ['tour_id' => $tour->id, 'admin_id' => $request->user()->id]);
        }

        return to_route('admin.tours.edit', $updatedTour)->with('success', 'Tour updated successfully.');
    }
    private function normalisePricing(Request $request, array $data): array
    {
        if (isset($data['catalogue_status'])) {
            $status = $data['catalogue_status'];
            unset($data['catalogue_status']);
            $data['is_published'] = $status === 'active';
            $data['archived_at'] = $status === 'archived' ? now() : null;
        }

        if (isset($data['zanzibar_pricing'])) {
            abort_unless(in_array($data['experience_type'], ['zanzibar_tour', 'water_sport'], true), 422);
            $policy = $data['zanzibar_pricing'];
            if (array_key_exists('pickup_zones', $policy)) {
                $data['zanzibar_pricing']['pickup_zones'] = $policy['pickup_zones'] ?? [];
            }
            if (($policy['min_guests'] ?? 1) > ($policy['max_guests'] ?? 70)
                || (($policy['valid_from'] ?? null) && ($policy['valid_until'] ?? null) && $policy['valid_from'] > $policy['valid_until'])) {
                throw ValidationException::withMessages(['zanzibar_pricing' => 'Check the group capacity and price validity range.']);
            }
            if (app()->isProduction() && $data['is_published'] && ! ZanzibarPricing::supplierApproved($policy)) {
                throw ValidationException::withMessages(['zanzibar_pricing' => 'Verify the supplier rates and conditions before publishing.']);
            }
            $starting = ZanzibarPricing::starting($policy);
            $data['price'] = $starting['price'] ?? 0;
            $data['pricing_unit'] = $starting['unit'];

            return $data;
        }
        if ($request->route('tour')?->zanzibar_pricing && app()->isProduction() && $data['is_published']
            && ! ZanzibarPricing::supplierApproved($request->route('tour')->zanzibar_pricing)) {
            throw ValidationException::withMessages(['zanzibar_pricing' => 'Verify the supplier rates and conditions before publishing.']);
        }

        if ($data['experience_type'] === 'safari') {
            $shared = $data['shared_adult_price'] ?? null;
            $private = $data['safari_private_price'] ?? null;
            $rates = array_filter([$shared, $private], fn ($rate) => $rate !== null);

            $data = array_diff_key($data, array_flip([
                'shared_group_adult_price', 'shared_child_price', 'shared_infant_price',
                'private_1_2_price', 'private_3_4_price', 'private_5_6_price', 'private_7_10_price',
                'private_child_supplement', 'large_group_quote',
            ]));

            return array_replace($data, [
                'shared_adult_price' => $shared,
                'safari_private_price' => $private,
                'shared_available' => $shared !== null || $private === null,
                'private_available' => $private !== null,
                'price' => $rates ? min($rates) : 0,
            ]);
        }

        if (! $request->has('shared_available') && ! $request->has('private_available')) {
            return $data;
        }

        $data['shared_available'] = $request->boolean('shared_available');
        $data['private_available'] = $request->boolean('private_available');
        $data['large_group_quote'] = $request->boolean('large_group_quote');

        if (! empty($data['pricing_unit'])) {
            return $data;
        }

        $prices = $data['shared_available']
            ? [$data['shared_adult_price'] ?? null]
            : [$data['private_1_2_price'] ?? null, $data['private_3_4_price'] ?? null, $data['private_5_6_price'] ?? null, $data['private_7_10_price'] ?? null];
        $prices = array_values(array_filter($prices, fn ($price) => $price !== null && $price !== ''));
        $data['price'] = $prices ? min(array_map('floatval', $prices)) : 0;

        return $data;
    }
}
