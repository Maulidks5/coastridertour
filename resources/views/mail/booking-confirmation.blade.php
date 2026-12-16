<x-mail::message>
@php($payment = $booking->paymentSummary())
# Your booking is confirmed

Hello {{ $booking->full_name }},

Thank you for booking **{{ $booking->acceptedQuote()['tour'] ?? $booking->tour->title }}** with Coast Rider Tour Company Limited.

**Booking reference:** {{ $booking->reference }}  
**Travel date:** {{ $booking->travel_date->format('F j, Y') }}  
**Guests:** {{ $booking->adults }} adult(s), {{ $booking->children }} child(ren)  
**Total due on arrival:** {{ $payment['currency'] }} {{ number_format($payment['balance_minor'] / 100, 2) }}

Your Payment Voucher is attached. Please keep it on your phone or print it and present it when you arrive. This voucher confirms the service and amount due; it is not proof of payment.

<x-mail::button :url="$voucherUrl">
Open payment voucher
</x-mail::button>

@if ($booking->acceptedQuote())
Please refer to your accepted quotation and voucher for included services.
@else
Please refer to your confirmed booking for included services.
@endif

Thanks,<br>
Coast Rider Tour Company Limited
</x-mail::message>
