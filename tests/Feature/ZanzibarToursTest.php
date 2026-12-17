<?php

namespace Tests\Feature;

use App\Jobs\SendBookingQuote;
use App\Mail\BookingQuoteMail;
use App\Mail\NewWebsiteSubmission;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\User;
use Database\Seeders\CoastRiderZanzibarPackagesSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ZanzibarToursTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewed_catalogue_replaces_old_public_packages_and_preserves_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $old = Tour::query()->where('slug', 'mnemba-island')->firstOrFail();
        $existing = $old->bookings()->create([
            'reference' => 'CRT-HISTORY', 'booking_type' => 'shared', 'full_name' => 'Past Traveller',
            'whatsapp' => '255712345678', 'travel_date' => now()->subDay(), 'adults' => 2,
            'children' => 0, 'pickup_zone' => 'not_sure', 'status' => 'completed',
        ]);
        $safaris = Tour::query()->where('experience_type', 'safari')->published()->pluck('id')->all();

        $this->seed(CoastRiderZanzibarPackagesSeeder::class);
        $this->assertSame(13, Tour::query()->whereNotNull('zanzibar_package_key')->count());
        $this->assertSame(0, Tour::query()->whereNotNull('zanzibar_package_key')->published()->count());
        $this->assertTrue($old->fresh()->is_published);
        app(CoastRiderZanzibarPackagesSeeder::class)->run(true);
        $this->assertFalse($old->fresh()->is_published);
        $this->assertTrue($existing->fresh()->tour->is($old));
        $this->assertSame($safaris, Tour::query()->where('experience_type', 'safari')->published()->pluck('id')->all());

        $this->get('/tours')->assertInertia(fn (Assert $page) => $page->component('Tours/Index')
            ->has('categories', 5)->has('tours.data', 13)
            ->where('tours.data.0.price', 49)->where('tours.data.12.pricingUnit', 'quad'));
        $this->get('/tours?sort=duration')->assertInertia(fn (Assert $page) => $page
            ->where('tours.data.0.title', 'Stone Town Walking Tour'));
        foreach (['marine-adventures' => 4, 'culture-history' => 3, 'nature-wildlife' => 2, 'outdoor-adventures' => 1, 'combination-tours' => 3] as $category => $count) {
            $this->get('/tours?category='.$category)->assertInertia(fn (Assert $page) => $page->has('tours.data', $count));
        }
        $this->assertSame(
            [49, 89, 69, 49, 49, 25, 35, 45, 99, 79, 99, 35, 79],
            Tour::query()->whereNotNull('zanzibar_package_key')->orderBy('sort_order')->get()->map(fn (Tour $tour) => (int) $tour->price)->all(),
        );
        $this->get('/tours/mnemba-island')->assertRedirect('/tours/mnemba-atoll-snorkeling-dolphin-watching')->assertStatus(301);
        $this->get('/tours/zanzibar-quad-bike-adventure')->assertInertia(fn (Assert $page) => $page->component('Safaris/Show')
            ->where('zanzibar', true)->where('tour.price', 79)->where('tour.pricingUnit', 'quad')
            ->has('tour.itinerary', 5)->has('tour.images', 2)->has('relatedTours', 3));
        $this->get('/tours/nakupenda-sandbank-tour')->assertInertia(fn (Assert $page) => $page
            ->has('imageCredits', 2)->where('imageCredits.0.photographer', 'lazyweaver')
            ->where('tour.included', fn ($items) => collect($items)->contains('Seafood lunch') && collect($items)->contains('Drinking water')));

        $quad = Tour::query()->where('zanzibar_package_key', 'zanzibar-quad-bike-adventure')->firstOrFail();
        $quad->update(['price' => 80]);
        $this->seed(CoastRiderZanzibarPackagesSeeder::class);
        $this->assertSame(80, (int) $quad->fresh()->price);
    }

    public function test_new_excursions_use_zone_specific_tiers_and_preserve_submitted_estimates(): void
    {
        Mail::fake();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.24']);
        app(CoastRiderZanzibarPackagesSeeder::class)->run(true);
        $this->artisan('zanzibar:catalogue', ['--publish' => true])->assertSuccessful();
        $this->assertSame(24, Tour::published()->count());
        $this->assertSame(13, Tour::query()->whereNotNull('archived_at')->count());
        foreach (['culture-heritage' => 7, 'nature-wildlife' => 2, 'marine-experiences' => 2, 'combination-tours' => 9, 'food-local-experiences' => 3, 'private-tailor-made-tours' => 1] as $category => $count) {
            $this->get('/tours?category='.$category)->assertInertia(fn (Assert $page) => $page->has('tours.data', $count));
        }
        $this->get('/tours?q=Freddie')->assertInertia(fn (Assert $page) => $page->has('tours.data', 1));

        $base = [
            'adults' => 2, 'children' => 0, 'infants' => 0, 'experience' => 'shared',
            'transfer' => 'none', 'hotel_location' => 'South & South East Coast',
        ];
        $estimate = fn (string $slug, array $options = []) => $this->getJson("/tours/{$slug}/estimate?".http_build_query($options + $base));
        $stoneTown = 'historic-stone-town-tour';
        foreach ([1 => 15200, 2 => 17800, 3 => 20700, 4 => 22800, 5 => 28500] as $adults => $expected) {
            $estimate($stoneTown, ['adults' => $adults])->assertOk()->assertJsonPath('subtotal_minor', $expected);
        }
        $estimate($stoneTown, ['children' => 2])->assertJsonPath('subtotal_minor', 23600)
            ->assertJsonPath('children', 2)->assertJsonPath('ages', []);
        $estimate($stoneTown, ['transfer' => 'round_trip', 'extras' => ['Unlisted activity']])
            ->assertJsonPath('subtotal_minor', 17800)->assertJsonCount(1, 'lines')->assertJsonPath('outstanding', []);
        $estimate('prison-island-half-day-tour', ['children' => 1, 'ages' => [9]])->assertJsonPath('subtotal_minor', 26400);
        $estimate('private-sunset-dinner-dhow-cruise', ['children' => 1, 'ages' => [9]])->assertJsonPath('subtotal_minor', 57600);
        $estimate($stoneTown, ['hotel_location' => 'North Coast'])->assertJsonPath('subtotal_minor', null);
        $estimate('design-your-day-zanzibar-private-tour', ['adults' => 6])->assertJsonPath('subtotal_minor', 23900);
        $estimate('design-your-day-zanzibar-private-tour', ['adults' => 7])->assertJsonPath('subtotal_minor', null);

        $this->post('/tour-requests', ['children' => 2] + $base + [
            'tour_slug' => $stoneTown, 'submission_key' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Stone Town Guest', 'email' => 'guest@example.test', 'whatsapp' => '+255712345678',
            'start_date' => now()->addWeek()->toDateString(), 'hotel' => 'Guest Hotel', 'consent' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $tour = Tour::where('slug', $stoneTown)->sole();
        $booking = Booking::sole();
        $this->assertTrue($booking->tour->is($tour));
        $this->assertSame('Guest Hotel', $booking->hotel);
        $this->assertSame(2, (int) $booking->children);
        $this->assertSame([], $booking->children_ages);
        $this->assertSame('included', $booking->enquiry_options['transfer']);
        $this->assertSame('South & South East Coast', $booking->enquiry_options['pricing_snapshot']['pickup_zone']);

        $policy = $tour->zanzibar_pricing;
        $policy['shared']['tiers'][1] = 93;
        $policy['pickup_zones'][] = 'North Coast';
        $payload = $tour->only(['tour_category_id', 'experience_type', 'title', 'slug', 'excerpt', 'description', 'duration', 'location', 'price', 'currency', 'pricing_unit']);
        $payload += ['zanzibar_pricing' => $policy, 'catalogue_status' => 'active', 'is_published' => true];
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => 'admin']))
            ->post('/admin/tours/'.$tour->slug, $payload)->assertSessionHasNoErrors();
        $this->artisan('zanzibar:catalogue', ['--publish' => true])->assertSuccessful();
        $estimate($stoneTown, ['hotel_location' => 'North Coast'])->assertJsonPath('subtotal_minor', 18600);
        $this->assertSame(23600, $booking->fresh()->enquiry_options['pricing_snapshot']['subtotal_minor']);
        $this->assertSame(24, Tour::published()->count());
    }

    public function test_quad_quote_request_uses_the_existing_dashboard_and_quotation_workflow(): void
    {
        Mail::fake();
        Bus::fake([SendBookingQuote::class]);
        app(CoastRiderZanzibarPackagesSeeder::class)->run(true);
        $slug = 'zanzibar-quad-bike-adventure';
        $this->get("/tours/{$slug}/request")->assertInertia(fn (Assert $page) => $page
            ->component('Safaris/Request')->where('zanzibar', true)->where('tour.slug', $slug)->has('submissionKey'));
        $payload = [
            'tour_slug' => $slug, 'submission_key' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Quad Guest', 'email' => 'quad@example.test', 'whatsapp' => '+255712345678',
            'start_date' => now()->addWeek()->toDateString(), 'adults' => 2, 'children' => 1,
            'experience' => 'shared', 'ages' => [10], 'transfer' => 'round_trip', 'hotel' => 'Guest Hotel',
            'hotel_location' => 'Paje', 'dietary' => 'Vegetarian', 'vehicles' => 2,
            'participants' => 3, 'notes' => 'Please confirm children’s eligibility.', 'consent' => true,
        ];
        $this->post('/tour-requests', array_replace($payload, ['participants' => 2]))->assertSessionHasErrors('participants');
        $result = $this->post('/tour-requests', $payload)->assertRedirect();
        $booking = Booking::query()->sole();
        $this->post('/tour-requests', $payload)->assertRedirect($result->headers->get('Location'));
        $this->assertDatabaseCount('bookings', 1);
        $this->assertSame('pending', $booking->status);
        $this->assertSame('158.00', $booking->estimated_price);
        $this->assertSame(15800, $booking->enquiry_options['pricing_snapshot']['subtotal_minor']);
        $this->assertSame('Paje', $booking->enquiry_options['hotel_location']);
        Mail::assertQueued(NewWebsiteSubmission::class, 1);
        $this->get($result->headers->get('Location'))->assertOk();

        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee($booking->reference);
        $this->get('/admin/bookings')->assertInertia(fn (Assert $page) => $page
            ->where('bookings.data.0.reference', $booking->reference)
            ->where('bookings.data.0.enquiryEstimate.subtotalMinor', 15800)
            ->where('bookings.data.0.enquiryEstimate.currency', 'USD')
            ->where('bookings.data.0.enquiryEstimate.hasOutstanding', true));
        $path = '/admin/bookings/'.$booking->reference;
        $this->get($path)->assertInertia(fn (Assert $page) => $page
            ->where('booking.usesQuotation', true)->where('booking.enquiryOptions.vehicles', 2)
            ->where('booking.enquiryOptions.dietary', 'Vegetarian'));
        $quotePayload = [
            'revision' => 0, 'valid_until' => now()->addDays(2)->toDateString(), 'currency' => 'USD',
            'items' => [['description' => 'Reviewed quote', 'amount' => 180]], 'inclusions' => 'Two quads',
        ];
        $this->post($path.'/quotes', $quotePayload)->assertSessionHasErrors('quote');
        $quad = $booking->tour;
        $quad->update(['zanzibar_pricing' => $quad->zanzibar_pricing + [
            'occupancy' => 2, 'driver_age' => 18, 'passenger_age' => 8, 'driver_requirements' => 'Valid driving licence',
        ]]);
        $policy = $quad->zanzibar_pricing;
        $policy['supplier_verified'] = true;
        $quad->update(['zanzibar_pricing' => $policy]);
        $this->post($path.'/quotes', $quotePayload)->assertSessionHasNoErrors();
        $this->assertSame('Zanzibar tour', $booking->fresh()->quote()['service_label']);
        $this->assertSame(15800, $booking->fresh()->quote()['enquiry_pricing_snapshot']['subtotal_minor']);
        $policy['shared']['rate'] = 99;
        $quad->update(['price' => 99, 'zanzibar_pricing' => $policy]);
        $this->getJson('/tours/'.$slug.'/estimate?adults=2&children=0&experience=shared&transfer=none&vehicles=2')
            ->assertOk()->assertJsonPath('subtotal_minor', 19800);
        $this->assertSame('158.00', $booking->fresh()->estimated_price);
        $this->assertSame(18000, $booking->fresh()->quote()['amount_minor']);
        $this->get($path.'/quotes/1/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post($path.'/quotes/send', ['revision' => 1])->assertSessionHasNoErrors();
        (new SendBookingQuote($booking->id, 1, $admin->id))->handle();
        Mail::assertSent(BookingQuoteMail::class);
        $this->post(URL::temporarySignedRoute('bookings.quote.accept', now()->addDay(), [
            'booking' => $booking, 'revision' => 1,
        ]))->assertRedirect();
        $this->patch($path, ['status' => 'confirmed'])->assertSessionHasErrors('quad_requirements_verified');
        $this->patch($path, ['status' => 'confirmed', 'quad_requirements_verified' => true])->assertSessionHasNoErrors();
        $this->assertTrue($booking->fresh()->hasConfirmedVoucher());
    }

    public function test_pricing_is_authoritative_and_keeps_unknown_amounts_separate(): void
    {
        app(CoastRiderZanzibarPackagesSeeder::class)->run(true);
        $tour = Tour::query()->where('slug', 'nakupenda-sandbank-tour')->firstOrFail();
        $path = '/tours/'.$tour->slug.'/estimate';
        $default = ['adults' => 2, 'children' => 0, 'experience' => 'shared', 'transfer' => 'none'];
        $price = fn (array $args) => $this->getJson($path.'?'.http_build_query(array_replace($default, $args)));

        foreach ([1 => 8900, 2 => 13000, 3 => 16500, 4 => 19600, 5 => 24500] as $adults => $subtotal) {
            $price(['adults' => $adults])->assertOk()->assertJsonPath('subtotal_minor', $subtotal);
        }
        $price(['children' => 2, 'ages' => [5, 11]])->assertJsonPath('subtotal_minor', 18800);
        $price(['adults' => 4, 'children' => 2, 'ages' => [5, 11]])->assertJsonPath('subtotal_minor', 25400);
        $price(['children' => 1, 'ages' => [12]])->assertJsonPath('adults', 3)->assertJsonPath('subtotal_minor', 16500);
        $price(['infants' => 1, 'ages' => [1], 'transfer' => 'round_trip', 'hotel_location' => 'Paje'])
            ->assertJsonPath('subtotal_minor', 13000)->assertJsonPath('outstanding', ['Infants', 'Hotel pickup', 'Hotel dropoff']);
        $price(['experience' => 'private'])->assertJsonPath('subtotal_minor', null)->assertJsonPath('outstanding', ['Private experience']);
        $price(['subtotal_minor' => 1])->assertUnprocessable()->assertJsonValidationErrors('subtotal_minor');
        $price(['adults' => 0])->assertUnprocessable()->assertJsonValidationErrors('adults');
        $price(['children' => 1, 'ages' => [42]])->assertUnprocessable()->assertJsonValidationErrors('ages.0');

        $policy = $tour->zanzibar_pricing;
        $policy['max_guests'] = 4;
        $policy['shared']['infant_policy'] = 'free';
        $policy['transfers'] = [['area' => 'Paje', 'seats' => 2, 'rate' => 15]];
        $tour->update(['zanzibar_pricing' => $policy]);
        $price(['infants' => 1, 'ages' => [2], 'transfer' => 'round_trip', 'hotel_location' => 'Paje'])
            ->assertJsonPath('subtotal_minor', 19000)->assertJsonPath('outstanding', []);
        $price(['adults' => 4, 'infants' => 1, 'ages' => [0]])->assertUnprocessable()->assertJsonValidationErrors('adults');

        $policy['shared']['model'] = 'fixed';
        $policy['shared']['rate'] = 42;
        $policy['shared']['child'] = null;
        $tour->update(['zanzibar_pricing' => $policy]);
        $price(['adults' => 3, 'children' => 1, 'ages' => [5]])
            ->assertJsonPath('subtotal_minor', 12600)->assertJsonPath('outstanding', ['Children']);

        foreach ([1, 2, 3] as $quads) {
            $this->getJson('/tours/zanzibar-quad-bike-adventure/estimate?'.http_build_query([
                ...$default, 'adults' => $quads, 'vehicles' => $quads,
            ]))->assertOk()->assertJsonPath('subtotal_minor', 7900 * $quads);
        }

        $payload = $tour->only(['tour_category_id', 'experience_type', 'title', 'slug', 'excerpt', 'description', 'duration', 'location', 'price', 'currency', 'pricing_unit']);
        $payload += ['zanzibar_pricing' => $policy, 'catalogue_status' => 'active', 'is_published' => true];
        $editor = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => 'editor']);
        $this->actingAs($editor)->post('/admin/tours/'.$tour->slug, $payload)->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => 'admin']);
        $this->actingAs($admin)->post('/admin/tours/'.$tour->slug, $payload)->assertSessionHasNoErrors();
        $this->assertSame(42, (int) $tour->fresh()->price);
        $price([])->assertJsonPath('subtotal_minor', 8400);
    }
}
