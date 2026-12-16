<?php

namespace App\Support;

use App\Models\Booking;
use Dompdf\Dompdf;
use Dompdf\Options;

class BookingVoucher
{
    public function pdf(Booking $booking): string
    {
        $booking->loadMissing('tour');

        return $this->render('pdf.booking-voucher', [
            'booking' => $booking,
            'acceptedQuote' => $booking->acceptedQuote(),
            'payment' => $booking->paymentSummary(),
        ]);
    }

    public function render(string $template, array $data): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($template, $data)->render());
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    public function filename(Booking $booking): string
    {
        return "Coast-Rider-Voucher-{$booking->reference}.pdf";
    }
}
