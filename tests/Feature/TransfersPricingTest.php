<?php

namespace Tests\Feature;

use App\Mail\NewWebsiteSubmission;
use App\Models\TransportRequest;
use App\Models\TransportRoute;
use App\Models\User;
use Database\Seeders\CoastRiderTransferRoutesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TransfersPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_routes_are_seeded_once_and_unverified_rates_are_private(): void
    {
        $legacy = DB::table('transport_routes')->insertGetId(['pickup_location' => 'Airport / Seaport', 'destination' => 'Nungwi / Kendwa', 'sedan_price' => 45]);
        $this->seed(CoastRiderTransferRoutesSeeder::class);
        $this->seed(CoastRiderTransferRoutesSeeder::class);
        $this->assertDatabaseHas('transport_routes', ['id' => $legacy, 'is_active' => false, 'sedan_price' => 45]);
        $this->assertSame(31, TransportRoute::count());

        $expected = [
            'Stone Town' => 20, 'Chukwani' => 15, 'Mtoni' => 25, 'Kibweni' => 25, 'Bububu' => 30,
            'H/Matt / Mangrove' => 40, 'Mangapwani' => 50, 'Sea Cliff' => 50, 'Kiwengwa' => 60,
            'Pwani Mchangani' => 65, 'Matemwe' => 70, 'Mkokotoni' => 60, 'Nungwi' => 75, 'Kendwa' => 75,
            'Pongwe' => 60, 'Chwaka' => 50, 'Uroa' => 50, 'Tunguu' => 40, 'Unguja Ukuu' => 50,
            'Jozani' => 50, 'Paje' => 60, 'Bwejuu' => 65, 'Dongwe' => 75, 'Michamvi' => 80,
            'Pingwe' => 80, 'Jambiani' => 75, 'Makunduchi' => 80, 'Kizimkazi' => 75, 'Fumba' => 45,
        ];
        foreach ($expected as $name => $amount) {
            $verified = ! in_array($name, ['Chukwani', 'H/Matt / Mangrove'], true);
            $this->assertDatabaseHas('transport_routes', [
                'pickup_location' => TransportRoute::AIRPORT, 'destination' => $name, 'route_price' => $amount,
                'currency' => 'USD', 'is_verified' => $verified, 'passenger_capacity' => 6,
            ]);
            $this->estimate(['destination' => $name])->assertOk()->assertJsonPath('subtotal_minor', $verified ? $amount * 200 : null);
        }
        $featured = TransportRoute::publiclyPriced()->where('is_featured', true)->orderBy('sort_order')->pluck('destination')->all();
        $this->assertSame(['Stone Town', 'Nungwi', 'Kendwa', 'Paje', 'Matemwe', 'Jambiani'], $featured);
        $this->get('/transfers')->assertInertia(fn (Assert $page) => $page->has('routes', 30)->has('airportPlaces', 29)->where('standardCapacity', 6)->where('terms', null));

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->patch('/admin/transport-routes/terms', ['transfer_terms_verified' => true])
            ->assertSessionHasErrors(['transfer_inclusions', 'transfer_exclusions']);
        $this->patch('/admin/transport-routes/terms', [
            'transfer_terms_verified' => true,
            'transfer_inclusions' => 'Private vehicle and driver',
            'transfer_exclusions' => 'Unplanned stops',
        ])->assertSessionHasNoErrors();
        $this->get('/transfers')->assertInertia(fn (Assert $page) => $page
            ->where('terms.inclusions', 'Private vehicle and driver')->where('terms.exclusions', 'Unplanned stops'));
    }

    public function test_direction_capacity_and_requested_services_determine_the_subtotal(): void
    {
        $this->seed(CoastRiderTransferRoutesSeeder::class);
        foreach (range(1, 6) as $passengers) {
            $this->estimate(['passengers' => $passengers])->assertJsonPath('subtotal_minor', 7500 * $passengers);
        }
        $this->estimate(['passengers' => 7])->assertJsonPath('subtotal_minor', null)
            ->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE')->assertJsonPath('outstanding.0', TransportRoute::GROUP_QUOTE_MESSAGE);
        $this->estimate(['passengers' => 6])->assertJsonPath('subtotal_minor', 45000);
        $this->estimate(['destination' => 'Nungwi-beach'])->assertJsonPath('destination', 'Nungwi')
            ->assertJsonPath('subtotal_minor', 15000);
        $this->estimate(['custom_location' => true])->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE')
            ->assertJsonPath('subtotal_minor', null);
        $departure = ['transfer_type' => 'departure', 'pickup_location' => 'Nungwi', 'destination' => TransportRoute::AIRPORT];
        $this->estimate($departure)->assertJsonPath('subtotal_minor', null);
        $this->estimate(['transfer_type' => 'round-trip'])->assertJsonPath('subtotal_minor', null)->assertJsonCount(0, 'lines');
        $layover = ['transfer_type' => 'layover', 'destination' => 'Zanzibar City & Spice Layover Experience'];
        $this->estimate($layover)->assertJsonPath('subtotal_minor', 20000)->assertJsonPath('outstanding.0', 'Entrance fees, meals and itinerary changes');
        $this->estimate($layover + ['passengers' => 6])->assertJsonPath('subtotal_minor', 20000);
        $this->estimate($layover + ['passengers' => 7])->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE')->assertJsonPath('subtotal_minor', null);

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $arrival = TransportRoute::where('catalogue_key', 'airport-nungwi')->sole();
        $this->actingAs($admin)->patch("/admin/transport-routes/{$arrival->id}", $this->route([
            'round_trip_passenger_price' => 30,
        ]))->assertSessionHasNoErrors();
        $this->estimate(['transfer_type' => 'round-trip'])->assertJsonPath('subtotal_minor', null)
            ->assertJsonPath('lines.0.total_minor', 6000);
        $this->post('/admin/transport-routes', $this->route($departure + [
            'route_type' => 'departure', 'route_price' => 82.50, 'round_trip_passenger_price' => 40, 'night_surcharge' => 7.5,
            'child_seat_capacity' => 2, 'child_seat_fee' => 4, 'luggage_capacity' => 4,
        ]))->assertSessionHasNoErrors();
        $this->estimate($departure)->assertJsonPath('subtotal_minor', 16500);
        $this->estimate(['transfer_type' => 'round-trip', 'return_time' => '23:30', 'child_seats' => 1, 'luggage' => 2])
            ->assertJsonPath('subtotal_minor', 15150)->assertJsonPath('lines.1.charges.child_seats_minor', 400)
            ->assertJsonPath('lines.1.charges.night_minor', 750)->assertJsonPath('outstanding.0', 'Luggage capacity');
        $this->estimate($departure + ['luggage' => 5])->assertJsonPath('subtotal_minor', null);

        $this->post('/admin/transport-routes', $this->route(['route_price' => 130, 'passenger_capacity' => 12, 'vehicle_category' => 'van']))
            ->assertSessionHasNoErrors();
        $this->estimate(['passengers' => 8])->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE')->assertJsonPath('subtotal_minor', null);
    }

    public function test_enquiry_snapshot_survives_rate_changes_and_duplicate_submissions(): void
    {
        Mail::fake();
        $this->seed(CoastRiderTransferRoutesSeeder::class);
        $route = TransportRoute::where('catalogue_key', 'airport-nungwi')->sole();
        $input = $this->pricing() + [
            'submission_key' => (string) Str::uuid(), 'full_name' => 'Transfer Guest', 'phone' => '+255700000002',
            'email' => 'guest@example.test', 'travel_date' => now()->addWeek()->toDateString(),
            'pickup_time' => '12:00', 'hotel_name' => 'Nungwi Hotel', 'flight_number' => 'TC 20',
            'consent' => true, 'estimated_price' => 1,
        ];
        $this->post('/transfers', $input)->assertRedirect('/transfers')->assertSessionHasNoErrors();
        $booking = TransportRequest::sole();
        $this->assertSame('150.00', $booking->estimated_price);
        $this->assertSame('Nungwi Hotel', $booking->hotel_name);
        $this->assertSame('new', $booking->status);
        $this->assertNull($booking->quote_amount);
        $this->assertSame(15000, $booking->price_breakdown['subtotal_minor']);

        $editor = User::factory()->create(['is_admin' => true, 'role' => 'editor']);
        $path = "/admin/transport-routes/{$route->id}";
        $this->actingAs($editor)->patch($path, $this->route(['route_price' => 91]))->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->patch($path, $this->route(['route_price' => 91, 'destination_aliases' => ['Nungwi Coast'], 'is_featured' => true, 'sort_order' => 0]))
            ->assertSessionHasNoErrors();
        $this->post('/admin/transport-routes', $this->route(['route_price' => 91]))->assertSessionHasErrors('destination');
        $this->seed(CoastRiderTransferRoutesSeeder::class);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('featuredTransfers.0.destination', 'Nungwi')->where('featuredTransfers.0.price', 91));
        $this->estimate(['destination' => 'nungwi coast'])->assertJsonPath('destination', 'Nungwi')->assertJsonPath('subtotal_minor', 18200);

        $this->post('/transfers', $input)->assertRedirect()->assertSessionHas('transport_request.reference', $booking->reference);
        $this->assertSame(1, TransportRequest::count());
        Mail::assertQueued(NewWebsiteSubmission::class, 1);
        $requestPath = "/admin/transport-requests/{$booking->reference}";
        $this->get($requestPath)->assertInertia(fn (Assert $page) => $page->where('request.hotelName', 'Nungwi Hotel')->where('request.pricingSnapshot.subtotal_minor', 15000));
        $this->patch($requestPath, ['status' => 'quoted', 'quote_amount' => '78.25', 'quote_currency' => 'USD'])->assertSessionHasNoErrors();
        $this->delete($path)->assertRedirect();
        $this->estimate()->assertJsonPath('subtotal_minor', null);
        $this->assertSame(15000, $booking->fresh()->quote_snapshot['enquiry']['subtotal_minor']);
        $this->assertSame(7825, $booking->fresh()->quote_snapshot['total_minor']);
        $this->assertSame('150.00', $booking->fresh()->estimated_price);
        $this->assertSame($route->id, (int) $booking->fresh()->transport_route_id);

        $group = array_replace($input, ['submission_key' => (string) Str::uuid(), 'passengers' => 7]);
        $this->post('/transfers', $group)->assertRedirect('/transfers')->assertSessionHasNoErrors();
        $groupRequest = TransportRequest::where('submission_key', $group['submission_key'])->sole();
        $this->assertNull($groupRequest->estimated_price);
        $this->assertSame('CUSTOM_QUOTE', $groupRequest->price_breakdown['pricing_mode']);
        $this->assertSame('new', $groupRequest->status);
    }

    public function test_round_trip_can_start_at_a_hotel_and_uses_both_directional_rates(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'role' => 'admin']));
        $trip = ['transfer_type' => 'round-trip', 'pickup_location' => 'Nungwi', 'destination' => 'Paje'];
        $this->post('/admin/transport-routes', $this->route([
            'route_type' => 'hotel', 'pickup_location' => 'Nungwi', 'destination' => 'Paje',
            'route_price' => 80, 'round_trip_passenger_price' => 45,
        ]))->assertSessionHasNoErrors();
        $this->estimate($trip)->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE')->assertJsonPath('subtotal_minor', null);

        $this->post('/admin/transport-routes', $this->route([
            'route_type' => 'hotel', 'pickup_location' => 'Paje', 'destination' => 'Nungwi',
            'route_price' => null, 'round_trip_passenger_price' => 60,
        ]))->assertSessionHasNoErrors();
        $this->estimate($trip)->assertJsonPath('pickup_location', 'Nungwi')->assertJsonPath('subtotal_minor', 21000)
            ->assertJsonPath('lines.0.base_minor', 4500)->assertJsonPath('lines.1.base_minor', 6000);
        $this->estimate(['transfer_type' => 'hotel'] + $trip)->assertJsonPath('subtotal_minor', 16000);
        $this->estimate(['transfer_type' => 'hotel', 'pickup_location' => 'Paje', 'destination' => 'Nungwi'])
            ->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE');
        $this->estimate($trip + ['passengers' => 1])->assertJsonPath('subtotal_minor', 10500);
        $this->estimate($trip + ['passengers' => 3])->assertJsonPath('subtotal_minor', 31500)->assertJsonPath('pricing_unit', 'passenger');
        $this->estimate($trip + ['passengers' => 7])->assertJsonPath('pricing_mode', 'CUSTOM_QUOTE');
    }

    private function pricing(): array
    {
        return [
            'transfer_type' => 'arrival', 'pickup_location' => TransportRoute::AIRPORT,
            'destination' => 'Nungwi', 'passengers' => 2, 'luggage' => 0, 'child_seats' => 0,
        ];
    }

    private function estimate(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/transfers/estimate?'.http_build_query($overrides + $this->pricing()));
    }

    private function route(array $overrides): array
    {
        return $overrides + [
            'route_type' => 'arrival', 'pickup_location' => TransportRoute::AIRPORT, 'destination' => 'Nungwi',
            'route_price' => 75, 'passenger_capacity' => 6, 'vehicle_category' => 'private-vehicle',
            'child_seat_capacity' => 0, 'child_seat_fee' => 0, 'night_surcharge' => 0, 'night_start' => '22:00',
            'night_end' => '06:00', 'is_verified' => true, 'is_active' => true, 'is_featured' => false, 'sort_order' => 50,
        ];
    }
}
