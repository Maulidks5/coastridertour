import { EstimateBreakdown, type Estimate } from "@/Components/ZanzibarTripFields";
import { useState } from "react";
import { Head, useForm } from "@inertiajs/react";
import { Check, Copy, Download, Eye, MessageCircle, ShieldCheck } from "lucide-react";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";

type Props = {
  booking: {
    reference: string;
    tourTitle: string;
    tourSlug: string;
    travelDate: string;
    adults: number;
    children: number;
    childrenAges: number[];
    bookingType: string;
    pickupZone: string | null;
    pricingSnapshot?: Estimate | null;
    transferRequest: string | null;
    hotelLocation: string | null;
    estimatedPrice: number | null;
    estimatedCurrency: string | null;
    quotedPrice: number | null;
    quotedCurrency: string | null;
    status: string;
    voucherUrl: string | null;
    isSafari: boolean;
    quote: { revision: number; amount_minor: number; currency: string; valid_until: string; inclusions: string; exclusions: string | null; terms: string | null; items: { description: string; amount_minor: number }[] } | null;
    quoteStatus: string | null;
    acceptUrl: string | null;
    payment: { paid_minor: number; balance_minor: number; currency: string | null; status: string };
  };
};

export default function BookingSuccess({ booking }: Props) {
  const site = useSiteConfig();
  const acceptance = useForm<{ quote?: string }>({});
  const money = (minor: number, currency: string) => new Intl.NumberFormat("en-US", { style: "currency", currency }).format(minor / 100);
  const paymentCurrency = booking.payment.currency;
  const quote = booking.quote;
  const [copied, setCopied] = useState(false);
  const pickupLabel = ({ stone_town: "Stone Town / Airport", north: "North Coast", east: "East Coast", south_east: "South & South East Coast", other: "Other area", not_sure: "Not sure yet", dar_es_salaam: "Dar es Salaam", arusha: "Arusha", zanzibar: "Zanzibar" } as Record<string, string>)[booking.pickupZone ?? ""] ?? booking.pickupZone?.replaceAll("_", " ") ?? "Not provided";
  const guestsLabel = booking.isSafari && booking.children === 0
    ? `${booking.adults} ${booking.adults === 1 ? "traveller" : "travellers"}`
    : `${booking.adults} ${booking.adults === 1 ? "adult" : "adults"}${booking.children > 0 ? `, ${booking.children} ${booking.children === 1 ? "child" : "children"}` : ""}`;
  const confirmed = Boolean(booking.voucherUrl);
  const statusLabel = confirmed ? "Booking confirmed" : booking.status === "cancelled" ? "Booking cancelled" : "Booking request received";
  const message = `Hello Coast Rider, I’m following up on booking ${booking.reference} for ${booking.tourTitle}.`;
  const estimatedPrice = booking.estimatedPrice && booking.estimatedCurrency
    ? new Intl.NumberFormat("en-US", { style: "currency", currency: booking.estimatedCurrency, maximumFractionDigits: 0 }).format(booking.estimatedPrice)
    : null;
  const quotedPrice = booking.quotedPrice && booking.quotedCurrency
    ? new Intl.NumberFormat("en-US", { style: "currency", currency: booking.quotedCurrency, maximumFractionDigits: 0 }).format(booking.quotedPrice)
    : null;

  return (
    <div className="min-h-screen bg-[var(--sand)]/45">
      <Head title={statusLabel}>
        <meta head-key="robots" name="robots" content="noindex,nofollow" />
      </Head>
      <Navbar />
      <main className="mx-auto flex max-w-3xl items-center px-4 py-20 sm:px-6 md:min-h-[65vh]">
        <section className="w-full rounded-3xl border border-border bg-card p-7 text-center shadow-[var(--shadow-soft)] md:p-12">
          <span className="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[var(--turquoise)]/15 text-[var(--turquoise)]">
            <Check className="h-8 w-8" />
          </span>
          <p className="mt-6 text-xs font-bold uppercase tracking-[0.2em] text-[var(--turquoise)]">{statusLabel}</p>
          <h1 className="mt-2 font-display text-3xl font-bold md:text-5xl">{confirmed ? "Your tour is booked" : booking.status === "cancelled" ? "Your booking was cancelled" : "Your request is awaiting review"}</h1>
          <p className="mx-auto mt-4 max-w-xl text-sm leading-7 text-muted-foreground md:text-base">
            Your booking for <strong className="text-foreground">{booking.tourTitle}</strong> {confirmed ? "is confirmed. Download your voucher and present it when you arrive. Check your payment balance below." : booking.status === "cancelled" ? "has been cancelled." : "was received. Our team will review it and contact you once it is confirmed."}
          </p>

          <div className="mx-auto mt-8 max-w-md rounded-2xl bg-[var(--sand)]/70 p-5 text-left text-sm">
            <div className="flex items-center justify-between gap-4"><span className="text-muted-foreground">Reference</span><span className="flex min-w-0 items-center gap-2"><strong className="truncate">{booking.reference}</strong><button type="button" aria-label="Copy booking reference" onClick={async () => { await navigator.clipboard.writeText(booking.reference); setCopied(true); window.setTimeout(() => setCopied(false), 2000); }} className="grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-border bg-white text-[var(--ocean)]">{copied ? <Check className="h-4 w-4" /> : <Copy className="h-4 w-4" />}</button></span></div>
            <div className="mt-3 flex justify-between gap-4"><span className="text-muted-foreground">Travel date</span><strong>{booking.travelDate}</strong></div>
            <div className="mt-3 flex justify-between gap-4"><span className="text-muted-foreground">Tour style</span><strong className="capitalize">{booking.isSafari ? "Safari" : booking.bookingType}</strong></div>
            <div className="mt-3 flex justify-between gap-4"><span className="text-muted-foreground">Guests</span><strong>{guestsLabel}</strong></div>
            {booking.childrenAges.length > 0 && <div className="mt-3 flex justify-between gap-4"><span className="text-muted-foreground">Children ages</span><strong>{booking.childrenAges.join(", ")}</strong></div>}
            <div className="mt-3 flex justify-between gap-4">
              <span className="text-muted-foreground">{booking.transferRequest ? "Hotel transfer" : "Pickup area"}</span>
              <strong className="text-right">
                {booking.transferRequest
                  ? [{ none: "No transfer requested", pickup: "Pickup requested", dropoff: "Drop-off requested", round_trip: "Pickup and drop-off requested" }[booking.transferRequest], booking.hotelLocation].filter(Boolean).join(" · ")
                  : pickupLabel}
              </strong>
            </div>
            {estimatedPrice && !quotedPrice && (!booking.pricingSnapshot || confirmed) && <div className="mt-3 flex justify-between gap-4"><span className="text-muted-foreground">{confirmed ? "Booking total" : "Estimated total"}</span><strong>{estimatedPrice}</strong></div>}
            {quotedPrice && <div className="mt-3 flex justify-between gap-4"><span className="text-muted-foreground">Quoted total</span><strong>{quotedPrice}</strong></div>}
            {confirmed && paymentCurrency && <p className="mt-4 border-t border-border pt-3 text-sm text-muted-foreground">
              Payment status: {booking.payment.status}. Recorded payments {money(booking.payment.paid_minor, paymentCurrency)}. Balance {money(booking.payment.balance_minor, paymentCurrency)}.
            </p>}
          </div>

          {booking.pricingSnapshot && !confirmed && !quote && <section className="mx-auto mt-5 max-w-md text-left"><EstimateBreakdown snapshot={booking.pricingSnapshot} /></section>}

          {quote && booking.status !== "cancelled" && (
            <section className="mx-auto mt-7 max-w-md rounded-2xl border border-slate-200 p-5 text-left">
              <h2 className="font-display text-xl font-bold">{booking.isSafari ? "Safari" : "Zanzibar tour"} quotation · Revision {quote.revision}</h2>
              <p className="mt-2 text-sm text-slate-600">Valid through {quote.valid_until}</p>
              <ul className="my-3 grid gap-2 text-sm">{quote.items.map((item, index) => <li key={index} className="flex justify-between gap-4"><span>{item.description}</span><span>{money(item.amount_minor, quote.currency)}</span></li>)}</ul>
              <p className="border-t pt-2 font-bold">Total {money(quote.amount_minor, quote.currency)}</p>
              <div className="mt-3 text-sm"><h3 className="font-bold">Included</h3><p className="whitespace-pre-wrap">{quote.inclusions}</p></div>
              {quote.exclusions && <div className="mt-3 text-sm"><h3 className="font-bold">Excluded</h3><p className="whitespace-pre-wrap">{quote.exclusions}</p></div>}
              {quote.terms && <div className="mt-3 text-sm"><h3 className="font-bold">Terms</h3><p className="whitespace-pre-wrap">{quote.terms}</p></div>}
              {booking.acceptUrl && <button type="button" disabled={acceptance.processing} onClick={() => acceptance.post(booking.acceptUrl!)} className="mt-4 min-h-11 rounded-lg bg-[var(--ocean)] px-4 font-bold text-white">Accept quote</button>}
              {acceptance.errors.quote && <p role="alert" className="mt-2 text-sm text-rose-700">{acceptance.errors.quote}</p>}
              {booking.quoteStatus === "accepted" && !confirmed && <p className="mt-3 text-sm font-semibold text-emerald-800">Quote accepted. Our team will confirm your booking.</p>}
            </section>
          )}

          {confirmed && <div className="mx-auto mt-8 max-w-2xl border-t border-border pt-8">
            <h2 className="font-display text-2xl font-bold">What happens next?</h2>
            <div className="mt-5 grid gap-3 text-left sm:grid-cols-3">
              <div className="rounded-xl border border-border p-4">
                <Check className="h-5 w-5 text-[var(--turquoise)]" />
                <p className="mt-3 text-sm font-bold">Booking confirmed</p>
                <p className="mt-1 text-xs leading-5 text-muted-foreground">Your booking reference and tour details are secured.</p>
              </div>
              <div className="rounded-xl border border-border p-4">
                <Download className="h-5 w-5 text-[var(--turquoise)]" />
                <p className="mt-3 text-sm font-bold">Keep your voucher</p>
                <p className="mt-1 text-xs leading-5 text-muted-foreground">Save the PDF on your phone and present it on arrival.</p>
              </div>
              <div className="rounded-xl border border-border p-4">
                <ShieldCheck className="h-5 w-5 text-[var(--turquoise)]" />
                <p className="mt-3 text-sm font-bold">Pay on arrival</p>
                <p className="mt-1 text-xs leading-5 text-muted-foreground">Check the remaining balance on your voucher.</p>
              </div>
            </div>
          </div>}

          <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            {booking.voucherUrl && <a
              href={booking.voucherUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-2 rounded-full bg-[var(--ocean)] px-6 py-3 font-bold text-white"
            >
              <Eye className="h-5 w-5" /> Open voucher
            </a>}
            <a
              href={getWhatsAppLink(message, site)}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-2 rounded-full bg-[#25D366] px-6 py-3 font-bold text-white"
            >
              <MessageCircle className="h-5 w-5" /> Continue on WhatsApp
            </a>
          </div>
        </section>
      </main>
      <Footer />
    </div>
  );
}
