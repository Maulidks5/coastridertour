<?php

use App\Models\TransportRoute;
use Database\Seeders\CoastRiderTransferRoutesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A conflicting manually configured six-seat tier must not be overwritten.
        $standard = DB::table('transport_routes')->where('passenger_capacity', 7)
            ->whereNotNull('catalogue_key')->whereIn('route_type', ['arrival', 'layover'])->get();
        foreach ($standard as $route) {
            $key = TransportRoute::pricingKey($route->route_type, $route->pickup_location, $route->destination, 6);
            if (DB::table('transport_routes')->where('route_key', $key)->where('id', '!=', $route->id)->exists()) {
                throw new RuntimeException("Resolve the existing six-seat rate for {$route->destination} before migrating.");
            }
        }

        Schema::table('transport_routes', function (Blueprint $table) {
            $table->json('pickup_aliases')->nullable();
            $table->json('destination_aliases')->nullable();
            $table->unsignedSmallInteger('passenger_capacity')->default(6)->change();
        });

        DB::transaction(function () use ($standard): void {
            foreach ($standard as $route) {
                DB::table('transport_routes')->where('id', $route->id)->update([
                    'passenger_capacity' => 6,
                    'route_key' => TransportRoute::pricingKey($route->route_type, $route->pickup_location, $route->destination, 6),
                ]);
            }
            foreach (CoastRiderTransferRoutesSeeder::ALIASES as $destination => $aliases) {
                DB::table('transport_routes')->whereNotNull('catalogue_key')->where('destination', $destination)
                    ->update(['destination_aliases' => json_encode($aliases, JSON_THROW_ON_ERROR)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('transport_routes', function (Blueprint $table) {
            $table->dropColumn(['pickup_aliases', 'destination_aliases']);
            $table->unsignedSmallInteger('passenger_capacity')->default(7)->change();
        });
    }
};
