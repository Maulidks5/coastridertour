<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ContactInquiry;
use App\Models\Tour;
use App\Models\TransportRequest;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $pending = Booking::query()->where('status', 'pending');
        $newSafaris = (clone $pending)->whereRelation('tour', 'experience_type', 'safari')->count();
        $pendingBookings = $pending->whereHas('tour', fn ($query) => $query->where('experience_type', '!=', 'safari'))->count();
        $quotesAwaitingAction = Booking::query()->whereIn('status', ['pending', 'contacted'])
            ->whereIn('quote_status', ['draft', 'sent', 'failed', 'accepted'])->count();
        $followUpsDue = Booking::query()->whereIn('status', ['pending', 'contacted'])
            ->where('follow_up_at', '<=', now())->count();
        $newTransfers = TransportRequest::query()->where('status', 'new')->count();

        $activity = Booking::query()->with('tour:id,title,experience_type')->latest()->limit(5)->get()->map(fn (Booking $item): array => [
            'type' => $item->tour->experience_type === 'safari' ? 'Safari' : 'Zanzibar tour', 'title' => $item->tour->title, 'customer' => $item->full_name,
            'reference' => $item->reference, 'status' => $item->status, 'date' => $item->travel_date->format('M j, Y'),
            'href' => "/admin/bookings/{$item->reference}", 'createdAt' => $item->created_at->toIso8601String(),
        ])->concat(ContactInquiry::query()->where('source', 'safari')->latest()->limit(5)->get()->map(fn (ContactInquiry $item): array => [
            'type' => 'Safari', 'title' => $item->subject, 'customer' => $item->name,
            'reference' => $item->reference, 'status' => $item->status, 'date' => $item->created_at->format('M j, Y'),
            'href' => "/admin/inquiries/{$item->reference}", 'createdAt' => $item->created_at->toIso8601String(),
        ]))->concat(TransportRequest::query()->latest()->limit(5)->get()->map(fn (TransportRequest $item): array => [
            'type' => 'Transfer', 'title' => "{$item->pickup_location} → {$item->destination}", 'customer' => $item->full_name,
            'reference' => $item->reference, 'status' => $item->status, 'date' => $item->travel_date->format('M j, Y'),
            'href' => "/admin/transport-requests/{$item->reference}", 'createdAt' => $item->created_at->toIso8601String(),
        ]))->sortByDesc('createdAt')->take(8)->values();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'publishedTours' => Tour::query()->published()->count(),
                'pendingBookings' => $pendingBookings,
                'newSafaris' => $newSafaris,
                'newTransfers' => $newTransfers,
                'quotesAwaitingAction' => $quotesAwaitingAction,
                'followUpsDue' => $followUpsDue,
                'needsAttention' => $pendingBookings + $newSafaris + $newTransfers,
            ],
            'recentActivity' => $activity,
        ]);
    }
}
