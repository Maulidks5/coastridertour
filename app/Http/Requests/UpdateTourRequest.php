<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin && $this->user()->is_active
            && (! $this->has('zanzibar_pricing') || $this->user()->can('manage-bookings'));
    }

    public function rules(): array
    {
        $tour = $this->route('tour');

        return [
            ...ZanzibarPricingRules::rules(),
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:99999'],
            'catalogue_status' => ['sometimes', Rule::in(['draft', 'active', 'archived'])],
            'tour_category_id' => ['required', 'integer', 'exists:tour_categories,id'],
            'experience_type' => ['required', Rule::in(['zanzibar_tour', 'water_sport', 'safari', 'kilimanjaro'])],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:180', Rule::unique('tours', 'slug')->ignore($tour)],
            'excerpt' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:10000'],
            'duration' => ['required', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:160'],
            'departure_location' => ['nullable', 'string', 'max:160'],
            'pricing_unit' => ['nullable', Rule::in(['person', 'quad', 'group']), 'prohibited_unless:experience_type,zanzibar_tour,water_sport'],
            'meeting_location' => ['nullable', 'string', 'max:255'],
            'important_information' => ['nullable', 'string', 'max:3000'],
            'operator_verified' => Rule::when(
                app()->isProduction() && $this->filled('pricing_unit') && ! $this->has('zanzibar_pricing') && $this->boolean('is_published') && ! $tour?->is_published,
                ['required', 'accepted'],
                ['nullable', 'boolean'],
            ),
            'safari_type' => ['nullable', 'string', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'shared_available' => ['boolean'],
            'shared_adult_price' => $this->input('experience_type') === 'safari'
                ? ['nullable', 'numeric', 'min:0.01', 'max:1999999.99', 'decimal:0,2']
                : ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'safari_private_price' => ['nullable', 'prohibited_unless:experience_type,safari', 'numeric', 'min:0.01', 'max:1999999.99', 'decimal:0,2'],
            'shared_group_adult_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'shared_child_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'shared_infant_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'private_available' => ['boolean'],
            'private_1_2_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'private_3_4_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'private_5_6_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'private_7_10_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'private_child_supplement' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'large_group_quote' => ['boolean'],
            'currency' => ['required', Rule::in(['USD', 'TZS', 'EUR'])],
            'minimum_age' => ['nullable', 'integer', 'min:0', 'max:100'],
            'difficulty' => ['nullable', Rule::in(['Easy', 'Moderate', 'Advanced', 'Varies'])],
            'pickup_details' => ['nullable', 'string', 'max:3000'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_featured' => ['boolean'],
            'is_popular' => ['boolean'],
            'is_published' => ['boolean'],
        ];
    }
}
