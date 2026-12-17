<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    protected $fillable = [
        'tour_category_id',
        'experience_type',
        'title',
        'slug',
        'excerpt',
        'description',
        'duration',
        'location',
        'departure_location',
        'safari_type',
        'safari_package_key',
        'zanzibar_package_key',
        'pricing_unit',
        'zanzibar_pricing',
        'archived_at',
        'meeting_location',
        'important_information',
        'price',
        'shared_available',
        'shared_adult_price',
        'shared_group_adult_price',
        'shared_child_price',
        'shared_infant_price',
        'private_available',
        'safari_private_price',
        'private_1_2_price',
        'private_3_4_price',
        'private_5_6_price',
        'private_7_10_price',
        'private_child_supplement',
        'large_group_quote',
        'currency',
        'rating',
        'reviews_count',
        'cover_image_path',
        'pickup_details',
        'minimum_age',
        'difficulty',
        'is_featured',
        'is_popular',
        'is_published',
        'sort_order',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'zanzibar_pricing' => 'array',
            'archived_at' => 'datetime',
            'price' => 'decimal:2',
            'per_adult_rates' => 'array',
            'shared_available' => 'boolean',
            'shared_adult_price' => 'decimal:2',
            'shared_group_adult_price' => 'decimal:2',
            'shared_child_price' => 'decimal:2',
            'shared_infant_price' => 'decimal:2',
            'private_available' => 'boolean',
            'safari_private_price' => 'decimal:2',
            'private_1_2_price' => 'decimal:2',
            'private_3_4_price' => 'decimal:2',
            'private_5_6_price' => 'decimal:2',
            'private_7_10_price' => 'decimal:2',
            'private_child_supplement' => 'decimal:2',
            'large_group_quote' => 'boolean',
            'rating' => 'decimal:1',
            'is_featured' => 'boolean',
            'is_popular' => 'boolean',
            'is_published' => 'boolean',
            'minimum_age' => 'integer',
        ];
    }

    /** @return array<string, float|null> */
    public function safariRates(): array
    {
        $rates = [];
        if ($this->shared_available) {
            $shared = $this->shared_adult_price ?? $this->price;
            $rates['shared'] = $shared > 0 ? (float) $shared : null;
        }
        if ($this->private_available && $this->safari_private_price > 0) {
            $rates['private'] = (float) $this->safari_private_price;
        } elseif ($this->private_available && (! $this->shared_available || $this->private_1_2_price > 0
            || $this->private_3_4_price > 0 || $this->private_5_6_price > 0 || $this->private_7_10_price > 0)) {
            // Previous private group totals require a manual quote.
            $rates['private'] = null;
        }

        return $rates ?: ['shared' => null];
    }

    public function safariStartingPrice(): float
    {
        $rates = array_filter($this->safariRates());

        return $rates ? min($rates) : 0;
    }

    public function fixedGroupGuestLimit(): ?int
    {
        if ($this->shared_available || ! $this->private_available || $this->per_adult_rates
            || (float) $this->price <= 0 || (float) $this->private_child_supplement !== 0.0) {
            return null;
        }

        $limit = 0;
        foreach ([2 => $this->private_1_2_price, 4 => $this->private_3_4_price, 6 => $this->private_5_6_price, 10 => $this->private_7_10_price] as $max => $rate) {
            if ($rate === null) {
                continue;
            }
            if ((float) $rate !== (float) $this->price || ($limit === 0 ? $max !== 2 : ! in_array([$limit, $max], [[2, 4], [4, 6], [6, 10]], true))) {
                return null;
            }
            $limit = $max;
        }

        return $limit ?: null;
    }

    public function usesZanzibarQuotation(): bool
    {
        return in_array($this->experience_type, ['zanzibar_tour', 'water_sport'], true)
            && $this->pricing_unit !== null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNull('archived_at');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TourCategory::class, 'tour_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(TourImage::class)->orderBy('sort_order');
    }

    public function highlights(): HasMany
    {
        return $this->hasMany(TourHighlight::class)->orderBy('sort_order');
    }

    public function inclusions(): HasMany
    {
        return $this->hasMany(TourInclusion::class)->orderBy('sort_order');
    }

    public function itineraryItems(): HasMany
    {
        return $this->hasMany(TourItineraryItem::class)->orderBy('sort_order');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(TourFaq::class)->orderBy('sort_order');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }
}
