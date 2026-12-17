<?php

namespace App\Http\Requests;

use App\Support\ZanzibarPricing;
use Illuminate\Validation\Rule;

class ZanzibarPricingRules
{
    public static function rules(): array
    {
        $money = ['nullable', 'numeric', 'decimal:0,2', 'between:0,999999.99'];
        $rules = [
            'zanzibar_pricing' => ['sometimes', 'nullable', 'array:shared,private,adult_age,child_age,guardian_age,min_age,min_guests,max_guests,occupancy,driver_age,passenger_age,driver_requirements,valid_from,valid_until,supplier_verified,age_policy_verified,pickup_zones,transfers,extras'],
            'zanzibar_pricing.adult_age' => ['nullable', 'integer', 'between:1,18', 'gt:zanzibar_pricing.child_age'],
            'zanzibar_pricing.child_age' => ['nullable', 'integer', 'between:1,17'],
            'zanzibar_pricing.guardian_age' => ['nullable', 'integer', 'between:18,120'],
            'zanzibar_pricing.min_age' => ['nullable', 'integer', 'between:0,120'],
            'zanzibar_pricing.min_guests' => ['nullable', 'integer', 'between:1,70'],
            'zanzibar_pricing.max_guests' => ['nullable', 'integer', 'between:1,70'],
            'zanzibar_pricing.occupancy' => ['nullable', 'integer', 'between:1,20'],
            'zanzibar_pricing.driver_age' => ['nullable', 'integer', 'between:18,120'],
            'zanzibar_pricing.passenger_age' => ['nullable', 'integer', 'between:0,120'],
            'zanzibar_pricing.driver_requirements' => ['nullable', 'string', 'max:500'],
            'zanzibar_pricing.supplier_verified' => ['boolean'],
            'zanzibar_pricing.age_policy_verified' => ['boolean'],
            'zanzibar_pricing.pickup_zones' => ['sometimes', 'nullable', 'array', 'list', 'max:6'],
            'zanzibar_pricing.pickup_zones.*' => ['required', 'distinct', Rule::in(ZanzibarPricing::ZONES)],
            'zanzibar_pricing.valid_from' => ['nullable', 'date_format:Y-m-d'],
            'zanzibar_pricing.valid_until' => ['nullable', 'date_format:Y-m-d'],
            'zanzibar_pricing.transfers' => ['nullable', 'array', 'list', 'max:10'],
            'zanzibar_pricing.transfers.*' => ['array:area,seats,rate'],
            'zanzibar_pricing.transfers.*.area' => ['required', 'distinct', Rule::in(array_unique([...ZanzibarPricing::AREAS, ...ZanzibarPricing::ZONES]))],
            'zanzibar_pricing.transfers.*.seats' => ['required', 'integer', 'between:1,70'],
            'zanzibar_pricing.transfers.*.rate' => $money,
            'zanzibar_pricing.extras' => ['nullable', 'array', 'list', 'max:15'],
            'zanzibar_pricing.extras.*' => ['array:name,rate'],
            'zanzibar_pricing.extras.*.name' => ['required', 'distinct', 'string', 'max:100'],
            'zanzibar_pricing.extras.*.rate' => $money,
        ];

        foreach (['shared', 'private'] as $type) {
            $key = "zanzibar_pricing.{$type}";
            $rules += [
                $key => ['nullable', 'array:model,tiers,rate,child,infant_policy,infant'],
                "{$key}.model" => ['required_with:'.$key, Rule::in(ZanzibarPricing::MODELS)],
                "{$key}.tiers" => ['nullable', 'array', 'list', 'size:4'],
                "{$key}.tiers.*" => $money,
                "{$key}.rate" => $money,
                "{$key}.child" => $money,
                "{$key}.infant_policy" => ['nullable', Rule::in(['free', 'fixed', 'request', 'prohibited'])],
                "{$key}.infant" => $money,
            ];
        }

        return $rules;
    }
}
