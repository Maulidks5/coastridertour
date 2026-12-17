<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tour_id',
        'booking_type',
        'estimated_price',
        'estimated_currency',
        'quoted_price',
        'quoted_currency',
        'reference',
        'full_name',
        'email',
        'whatsapp',
        'preferred_contact',
        'travel_date',
        'adults',
        'children',
        'children_ages',
        'pickup_zone',
        'hotel',
        'special_requests',
        'admin_notes',
        'status',
        'source',
        'submission_key',
        'enquiry_options',
        'follow_up_at',
        'follow_up_user_id',
        'contacted_at',
        'confirmed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'adults' => 'integer',
            'children' => 'integer',
            'children_ages' => 'array',
            'estimated_price' => 'decimal:2',
            'quoted_price' => 'decimal:2',
            'contacted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'follow_up_at' => 'datetime',
            'quote_revisions' => 'array',
            'enquiry_options' => 'array',
            'payment_entries' => 'array',
            'workflow_events' => 'array',
            'accepted_quote_revision' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function guestDescription(): string
    {
        if ($this->tour->experience_type === 'safari' && ! $this->children) {
            return $this->adults.' '.((int) $this->adults === 1 ? 'traveller' : 'travellers');
        }

        return "{$this->adults} adult(s), {$this->children} child(ren)";
    }

    public function hasConfirmedVoucher(): bool
    {
        return in_array($this->status, ['confirmed', 'completed'], true)
            && $this->confirmed_at !== null
            && ($this->quoted_price !== null || $this->estimated_price !== null);
    }

    public function usesQuotationWorkflow(): bool
    {
        return $this->enquiry_options !== null || $this->tour->experience_type === 'safari';
    }

    public function quote(?int $revision = null): ?array
    {
        $quotes = $this->quote_revisions ?? [];

        return $revision === null ? ($quotes[count($quotes) - 1] ?? null) : ($quotes[$revision - 1] ?? null);
    }

    public function acceptedQuote(): ?array
    {
        return $this->accepted_quote_revision ? $this->quote($this->accepted_quote_revision) : null;
    }

    public function recordEvent(string $action, ?int $actor, array $details = []): void
    {
        $this->workflow_events = [...($this->workflow_events ?? []), [
            'action' => $action,
            'user_id' => $actor,
            'at' => now()->toIso8601String(),
            'details' => $details,
        ]];
    }

    public function paymentSummary(): array
    {
        $quote = $this->acceptedQuote();
        $total = $quote['amount_minor'] ?? (int) round((float) ($this->quoted_price ?? $this->estimated_price) * 100);
        $currency = $quote['currency'] ?? ($this->quoted_price !== null ? $this->quoted_currency : $this->estimated_currency);
        if ($currency === null && $total > 0) {
            $currency = $this->estimated_currency ?? 'USD';
        }
        $paid = array_sum(array_column($this->payment_entries ?? [], 'amount_minor'));

        return [
            'total_minor' => $total,
            'paid_minor' => $paid,
            'balance_minor' => max(0, $total - $paid),
            'currency' => $currency,
            'status' => $paid <= 0 ? 'unpaid' : ($paid < $total ? 'partially paid' : 'paid'),
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }
}
