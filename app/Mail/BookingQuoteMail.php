<?php

namespace App\Mail;

use App\Support\BookingQuote;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BookingQuoteMail extends Mailable
{
    public function __construct(public array $quote, public string $quoteUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->quote['service_label'] ?? 'Safari').' quotation '.$this->quote['reference'].' · revision '.$this->quote['revision']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.booking-quote');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => app(BookingQuote::class)->pdf($this->quote),
            'Coast-Rider-Quote-'.$this->quote['reference'].'-v'.$this->quote['revision'].'.pdf')->withMime('application/pdf')];
    }
}
