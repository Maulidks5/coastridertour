<?php

namespace Tests\Feature;

use App\Jobs\SendBookingQuote;
use App\Mail\BookingQuoteMail;
use App\Mail\NewWebsiteSubmission;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\User;
use Database\Seeders\CoastRiderSafariPackagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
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
        $this->assertNull($booking->estimated_price);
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
        $this->patch($url, ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->assertTrue($booking->fresh()->hasConfirmedVoucher());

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
            'start_date' => now()->addMonth()->toDateString(), 'adults' => 2, 'children' => 0,
            'consent' => true, 'website' => '',
        ];
    }
}
