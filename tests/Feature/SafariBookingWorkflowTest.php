<?php

namespace Tests\Feature;

use App\Jobs\SendBookingQuote;
use App\Mail\BookingConfirmationMail;
use App\Mail\BookingQuoteMail;
use App\Mail\NewWebsiteSubmission;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\User;
use Database\Seeders\CoastRiderSafariPackagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SafariBookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_safari_submission_keeps_one_pending_booking_and_dashboard_entry(): void
    {
        Mail::fake();
        $this->seed(CoastRiderSafariPackagesSeeder::class);
        $this->get('/safaris')->assertInertia(fn (Assert $page) => $page->has('tours', 7));
        $tour = Tour::query()->where('slug', 'mikumi-day-safari-zanzibar')->firstOrFail();
        $this->get("/safaris/{$tour->slug}/request")->assertInertia(fn (Assert $page) => $page
            ->component('Safaris/Request')->where('tour.slug', $tour->slug)->has('submissionKey'));

        $payload = $this->payload($tour);
        $first = $this->post('/safari-requests', $payload)->assertRedirect();
        $this->post('/safari-requests', $payload)->assertRedirect($first->headers->get('Location'));
        $booking = Booking::sole();
        $this->assertStringStartsWith('SAF-', $booking->reference);
        $this->assertSame('pending', $booking->status);
        $this->assertSame('898.00', $booking->estimated_price);
        Mail::assertQueuedCount(1);
        Mail::assertQueued(NewWebsiteSubmission::class);

        $this->post('/safari-requests', array_replace($payload, ['email' => '']))->assertSessionHasErrors('email');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->where('stats.newSafaris', 1)->where('stats.pendingBookings', 0)
            ->where('recentActivity.0.type', 'Safari'));
        $this->get('/admin/bookings?service=safari')->assertInertia(fn (Assert $page) => $page
            ->where('bookings.data.0.reference', $booking->reference));

        $this->delete("/admin/bookings/{$booking->reference}")->assertRedirect('/admin/bookings');
        $this->assertSoftDeleted($booking);
        $this->patch("/admin/bookings/{$booking->reference}/restore")->assertRedirect();
        $this->assertNotSoftDeleted($booking);
    }

    public function test_flat_safari_rates_use_one_traveller_count_for_shared_and_private_estimates(): void
    {
        Mail::fake();
        $this->seed(CoastRiderSafariPackagesSeeder::class);
        $category = Tour::query()->where('experience_type', 'safari')->firstOrFail()->tour_category_id;
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $tourData = [
            'tour_category_id' => $category,
            'experience_type' => 'safari',
            'title' => 'Day Safari',
            'slug' => 'day-safari',
            'excerpt' => 'A guided day safari.',
            'description' => 'A guided day safari in Tanzania.',
            'duration' => '1 day',
            'location' => 'Mikumi',
            'price' => 0,
            'currency' => 'USD',
            'is_published' => true,
            'shared_adult_price' => 300.25,
            'safari_private_price' => 450,
            'private_1_2_price' => 99,
        ];
        $this->actingAs($admin)->post('/admin/tours', $tourData)->assertSessionHasNoErrors();
        $tour = Tour::where('slug', 'day-safari')->firstOrFail();
        $this->assertNull($tour->private_1_2_price);
        $this->get("/safaris/{$tour->slug}/request?experience=private")->assertInertia(fn (Assert $page) => $page
            ->where('defaults.experience', 'private')
            ->where('safariRates.shared', 300.25)->where('safariRates.private', 450)
            ->missing('safariChildren'));

        foreach (['shared' => '2101.75', 'private' => '3150.00'] as $experience => $total) {
            $this->post('/safari-requests', array_replace($this->payload($tour), [
                'experience' => $experience, 'adults' => 7, 'estimated_price' => 1,
            ]))->assertSessionHasNoErrors()->assertRedirect();
            $booking = Booking::where('booking_type', $experience)->sole();
            $this->assertSame($total, $booking->estimated_price);
            $this->assertSame('pending', $booking->status);
            $this->get("/admin/bookings/{$booking->reference}")->assertInertia(fn (Assert $page) => $page
                ->where('booking.bookingType', $experience)->where('booking.guests', '7 travellers')->where('booking.estimatedPrice', fn ($estimate) => (float) $estimate === (float) $total));
        }

        $this->post("/admin/tours/{$tour->slug}", array_replace($tourData, [
            'shared_adult_price' => '', 'safari_private_price' => 500,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(['private' => 500.0], $tour->fresh()->safariRates());
        $this->assertSame('3150.00', Booking::where('booking_type', 'private')->sole()->estimated_price);
        $this->post('/safari-requests', array_replace($this->payload($tour), ['experience' => 'shared']))
            ->assertSessionHasErrors('experience');

        $legacy = array_replace($this->payload($tour), ['children' => 1, 'experience' => 'private']);
        $this->post('/safari-requests', $legacy + ['ages' => [2]])->assertSessionHasNoErrors();
        $booking = Booking::where('submission_key', $legacy['submission_key'])->sole();
        $this->assertSame(3, (int) $booking->adults);
        $this->assertSame(0, (int) $booking->children);
        $this->assertSame('1500.00', $booking->estimated_price);
    }

    public function test_admin_can_duplicate_a_safari_as_an_independent_draft(): void
    {
        Mail::fake();
        $storage = Storage::fake('public');
        $this->seed(CoastRiderSafariPackagesSeeder::class);
        $source = Tour::where('slug', 'mikumi-day-safari-zanzibar')->sole();
        $directory = "tours/{$source->id}";
        $storage->put("{$directory}/cover.webp", 'cover');
        $storage->put("{$directory}/gallery/photo.webp", 'gallery photo');
        $source->update([
            'cover_image_path' => "/storage/{$directory}/cover.webp",
            'safari_private_price' => 600,
            'private_available' => true,
            'rating' => 5,
            'reviews_count' => 2,
        ]);
        $sourceImage = $source->images()->create([
            'path' => "/storage/{$directory}/gallery/photo.webp",
            'alt_text' => 'Elephants in Mikumi',
            'sort_order' => 99,
        ]);
        $source->faqs()->create(['question' => 'Where do we meet?', 'answer' => 'Zanzibar', 'sort_order' => 2]);
        $this->post('/safari-requests', $this->payload($source))->assertRedirect();

        $endpoint = "/admin/tours/{$source->slug}/duplicate";
        $this->actingAs(User::factory()->create(['is_admin' => false]))->post($endpoint)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'role' => 'admin']));
        $response = $this->post($endpoint)->assertSessionHasNoErrors();
        $draft = Tour::where('title', $source->title.' (Copy)')->sole();
        $response->assertRedirect(route('admin.tours.edit', $draft));
        $this->get("/safaris/{$draft->slug}")->assertNotFound();
        $this->assertTrue($source->fresh()->is_published);
        $this->assertFalse($draft->is_published || $draft->is_featured || $draft->is_popular);
        $this->assertNull($draft->safari_package_key);
        $this->assertSame(0, (int) $draft->reviews_count);
        $this->assertSame($source->safariRates(), $draft->safariRates());
        $this->assertSame($source->description, $draft->description);
        $this->assertSame(0, $draft->bookings()->count());
        foreach (['highlights', 'inclusions', 'itineraryItems', 'images', 'faqs'] as $relation) {
            $this->assertSame($source->{$relation}()->count(), $draft->{$relation}()->count());
        }

        $draftImage = $draft->images()->where('sort_order', 99)->sole();
        $this->assertSame($sourceImage->alt_text, $draftImage->alt_text);
        $this->assertStringStartsWith("/storage/tours/{$draft->id}/", $draft->cover_image_path);
        $this->assertStringStartsWith("/storage/tours/{$draft->id}/gallery/", $draftImage->path);
        $this->assertSame('cover', $storage->get(Str::after($draft->cover_image_path, '/storage/')));
        $this->assertSame('gallery photo', $storage->get(Str::after($draftImage->path, '/storage/')));
        $this->delete("/admin/tours/{$draft->slug}/images/{$draftImage->id}")->assertRedirect();
        $storage->assertExists(Str::after($sourceImage->path, '/storage/'));

        $this->post($endpoint)->assertSessionHasNoErrors();
        $this->assertSame(2, Tour::where('title', $source->title.' (Copy)')->distinct()->count('slug'));

        $filesBefore = $storage->allFiles();
        $source->images()->create(['path' => "/storage/{$directory}/missing.webp", 'sort_order' => 100]);
        $this->post($endpoint)->assertSessionHasErrors('duplicateSafari');
        $this->assertSame(2, Tour::where('title', $source->title.' (Copy)')->count());
        $this->assertSame($filesBefore, $storage->allFiles());
    }

    public function test_admin_confirms_a_safari_in_one_step_at_the_final_price(): void
    {
        Mail::fake();
        $this->seed(CoastRiderSafariPackagesSeeder::class);
        $tour = Tour::where('slug', 'mikumi-day-safari-zanzibar')->sole();
        $this->post('/safari-requests', $this->payload($tour))->assertRedirect();
        $booking = Booking::sole();
        $path = "/admin/bookings/{$booking->reference}";
        $payload = [
            'status' => 'confirmed', 'confirm_safari' => true,
            'quoted_price' => '925.50', 'quoted_currency' => 'USD',
        ];

        $editor = User::factory()->create(['is_admin' => true, 'role' => 'editor']);
        $this->actingAs($editor)->patch($path, $payload)->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get($path)->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Bookings/SafariConfirmation')->where('booking.finalPrice', 898)
            ->where('booking.canConfirmSafari', true)->missing('booking.quotes')->missing('booking.adminNotes'));
        $this->patch($path, ['status' => 'confirmed', 'confirm_safari' => true])->assertSessionHasErrors('quoted_price');
        $this->patch($path, $payload)->assertSessionHasNoErrors();
        $booking->refresh();

        $this->assertTrue($booking->hasConfirmedVoucher());
        $this->assertSame('925.50', $booking->quoted_price);
        $this->assertNull($booking->acceptedQuote());
        $this->assertSame(92550, $booking->paymentSummary()['total_minor']);
        $this->patch($path, array_replace($payload, ['quoted_price' => '1000.00']))->assertSessionHasNoErrors();
        $this->assertSame('925.50', $booking->fresh()->quoted_price);
        Mail::assertQueued(BookingConfirmationMail::class, 1);
        $voucher = URL::temporarySignedRoute('bookings.voucher', now()->addDay(), ['booking' => $booking]);
        $this->get($voucher)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_quote_is_sent_accepted_confirmed_and_paid_through_the_existing_booking(): void
    {
        Mail::fake();
        Bus::fake([SendBookingQuote::class]);
        $this->seed(CoastRiderSafariPackagesSeeder::class);
        $tour = Tour::query()->where('slug', 'mikumi-day-safari-zanzibar')->firstOrFail();
        $this->post('/safari-requests', $this->payload($tour))->assertRedirect();
        $booking = Booking::sole();
        $url = "/admin/bookings/{$booking->reference}";
        $this->actingAs(User::factory()->create(['is_admin' => true, 'role' => 'editor']))
            ->post($url.'/quotes')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->patch($url, ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->patch($url, ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('booking.canConfirmSafari', true));

        $this->post($url.'/quotes', [
            'revision' => 0, 'valid_until' => now()->addDays(3)->toDateString(), 'currency' => 'USD',
            'items' => [['description' => 'Safari for two', 'amount' => '898.00']],
            'inclusions' => 'Flights and hotel transfers',
        ])->assertSessionHasNoErrors();
        $this->get($url.'/quotes/1/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post($url.'/quotes/send', ['revision' => 1])->assertSessionHasNoErrors();
        $this->assertSame('queued', $booking->fresh()->quote_status);
        $this->post($url.'/quotes/send', ['revision' => 1])->assertSessionHasErrors('send');
        (new SendBookingQuote($booking->id, 1, $admin->id))->handle();
        Mail::assertSent(BookingQuoteMail::class);

        $accept = URL::temporarySignedRoute('bookings.quote.accept', now()->addDay(), ['booking' => $booking, 'revision' => 1]);
        $this->post($accept)->assertRedirect();
        $this->assertSame(1, $booking->fresh()->accepted_quote_revision);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('booking.canConfirmSafari', true));
        $this->patch($url, ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->assertTrue($booking->fresh()->hasConfirmedVoucher());
        $voucher = URL::temporarySignedRoute('bookings.voucher', now()->addDay(), ['booking' => $booking]);
        $this->get($voucher)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('booking.canConfirmSafari', false));

        $payment = ['amount' => '200.00', 'method' => 'bank transfer', 'reference' => 'LOCAL-200'];
        $this->post($url.'/payments', $payment)->assertSessionHasNoErrors();
        $this->post($url.'/payments', $payment)->assertSessionHasErrors('reference');
        $this->assertSame(69800, $booking->fresh()->paymentSummary()['balance_minor']);
        $this->assertSame('partially paid', $booking->fresh()->paymentSummary()['status']);
    }

    private function payload(Tour $tour): array
    {
        return [
            'tour_slug' => $tour->slug, 'submission_key' => (string) Str::uuid(),
            'name' => 'Safari Guest', 'email' => 'guest@example.test', 'whatsapp' => '+255700000001',
            'start_date' => now()->addMonth()->toDateString(), 'adults' => 2,
            'consent' => true, 'website' => '',
        ];
    }
}
