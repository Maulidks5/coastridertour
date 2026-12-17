import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, Download, MessageCircle } from "lucide-react";
import type { FormEvent, ReactNode } from "react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminStatusBadge } from "@/Components/AdminStatusBadge";
import { BookingPayments, type SafariWorkflowData } from "./SafariWorkflow";

type Props = {
  booking: Pick<SafariWorkflowData, "reference" | "status" | "email" | "canManage" | "payment" | "payments"> & {
    fullName: string;
    whatsapp: string;
    tour: string;
    travelDate: string;
    guests: string;
    bookingType: string;
    pickup: string | null;
    specialRequests: string | null;
    canConfirmSafari: boolean;
    quoteQueued: boolean;
    priceLocked: boolean;
    finalPrice: number;
    currency: string;
    estimatedPrice: number | null;
    estimatedCurrency: string | null;
    voucherUrl: string | null;
  };
  statuses: string[];
};

const panel = "rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6";
const input = "w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base font-normal";
const secondaryButton = "inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 font-semibold text-[var(--ocean)] disabled:opacity-50";

function formatMoney(value: number, currency: string) {
  return new Intl.NumberFormat("en-US", { style: "currency", currency }).format(value);
}

export default function SafariConfirmation({ booking, statuses }: Props) {
  const path = `/admin/bookings/${booking.reference}`;
  const confirmation = useForm({
    status: "confirmed",
    confirm_safari: true,
    quoted_price: booking.finalPrice > 0 ? booking.finalPrice.toFixed(2) : "",
    quoted_currency: booking.currency,
  });
  const statusForm = useForm({ status: booking.status });
  const number = booking.whatsapp.replace(/[^\d]/g, "");

  function confirmBooking(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    confirmation.patch(path, { preserveScroll: true });
  }

  function changeStatus(status: string, prompt?: string) {
    if (prompt && !window.confirm(prompt)) return;
    statusForm.transform(() => ({ status }));
    statusForm.patch(path, { preserveScroll: true });
  }

  return (
    <AdminLayout title={booking.reference}>
      <div className="mx-auto max-w-5xl">
        <Link href="/admin/bookings?service=safari" className="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[var(--ocean)]">
          <ArrowLeft size={16} aria-hidden="true" /> Safari bookings
        </Link>

        <header className="my-4 flex flex-wrap items-end justify-between gap-3">
          <div>
            <div className="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-600">
              {booking.reference} <AdminStatusBadge status={booking.status} />
            </div>
            <h1 className="mt-2 font-display text-3xl font-bold text-[var(--ocean)] sm:text-4xl">{booking.fullName}</h1>
          </div>
          {booking.voucherUrl && <a className={secondaryButton} href={booking.voucherUrl}><Download size={16} aria-hidden="true" /> Download voucher</a>}
        </header>

        <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,23rem)]">
          <section className={panel} aria-labelledby="safari-details">
            <h2 id="safari-details" className="font-display text-xl font-bold text-[var(--ocean)]">{booking.tour}</h2>
            <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
              <Detail label="Travel date">{booking.travelDate}</Detail>
              <Detail label="Travellers">{booking.guests}</Detail>
              <Detail label="Safari option">{booking.bookingType === "private" ? "Private" : "Shared"}</Detail>
              {booking.pickup && <Detail label="Pickup"><span className="capitalize">{booking.pickup}</span></Detail>}
              {booking.email && <Detail label="Email"><a className="break-all underline underline-offset-2" href={`mailto:${booking.email}`}>{booking.email}</a></Detail>}
              {number && <Detail label="WhatsApp"><a className="inline-flex items-center gap-1 underline underline-offset-2" href={`https://wa.me/${number}`} target="_blank" rel="noopener noreferrer"><MessageCircle size={14} aria-hidden="true" />{booking.whatsapp}</a></Detail>}
            </dl>
            {booking.specialRequests && <div className="mt-4 rounded-xl bg-slate-50 p-3 text-sm">
              <p className="font-semibold">Guest request</p>
              <p className="mt-1 whitespace-pre-wrap break-words text-slate-700">{booking.specialRequests}</p>
            </div>}
          </section>

          {booking.canConfirmSafari ? <form onSubmit={confirmBooking} className={panel} aria-labelledby="confirm-booking">
            <h2 id="confirm-booking" className="font-display text-xl font-bold text-[var(--ocean)]">Confirm Safari</h2>
            {booking.priceLocked ? <p className="mt-3 text-sm text-slate-700">Agreed total <strong>{formatMoney(booking.finalPrice, booking.currency)}</strong></p> : <>
              {booking.estimatedPrice != null && booking.estimatedCurrency && <p className="mt-2 text-sm text-slate-600">Enquiry estimate {formatMoney(booking.estimatedPrice, booking.estimatedCurrency)}</p>}
              <div className="mt-4 grid grid-cols-[minmax(0,1fr)_5.5rem] gap-3">
                <label className="grid gap-1.5 text-sm font-semibold">Final total
                  <input className={input} type="number" inputMode="decimal" min="1" max="99999999" step="0.01" required value={confirmation.data.quoted_price} onChange={(e) => confirmation.setData("quoted_price", e.target.value)} />
                </label>
                <label className="grid gap-1.5 text-sm font-semibold">Currency
                  <select className={input} value={confirmation.data.quoted_currency} onChange={(e) => confirmation.setData("quoted_currency", e.target.value)}>
                    {["USD", "TZS", "EUR", "GBP"].map((currency) => <option key={currency}>{currency}</option>)}
                  </select>
                </label>
              </div>
            </>}
            <p className="mt-3 text-sm text-slate-600">{booking.email ? "The guest receives a confirmation email and voucher." : "The voucher will be ready to download after confirmation."}</p>
            {Object.values(confirmation.errors).map((error) => <p key={error} role="alert" className="mt-2 text-sm text-red-700">{error}</p>)}
            <button type="submit" disabled={confirmation.processing || statusForm.processing} className="mt-4 min-h-11 w-full rounded-xl bg-[var(--ocean)] px-4 py-3 text-sm font-bold text-white disabled:opacity-50">
              {confirmation.processing ? "Confirming…" : "Confirm booking"}
            </button>
          </form> : booking.quoteQueued && <p className={panel}>A quotation email is being sent. Confirmation will be available after delivery finishes.</p>}
        </div>

        {booking.voucherUrl && <div className="mt-5"><BookingPayments booking={booking} /></div>}

        {(statuses.includes("completed") || statuses.includes("cancelled")) && <div className="mt-5 flex flex-wrap items-center gap-2">
          {statuses.includes("completed") && <button type="button" className={secondaryButton} disabled={statusForm.processing || confirmation.processing} onClick={() => changeStatus("completed")}>Mark completed</button>}
          {statuses.includes("cancelled") && <button type="button" className={secondaryButton} disabled={statusForm.processing || confirmation.processing} onClick={() => changeStatus("cancelled", "Cancel this Safari booking?")}>Cancel booking</button>}
          {statusForm.errors.status && <p role="alert" className="text-sm text-red-700">{statusForm.errors.status}</p>}
        </div>}
      </div>
    </AdminLayout>
  );
}

function Detail({ label, children }: { label: string; children: ReactNode }) {
  return <div className="min-w-0"><dt className="font-semibold text-slate-600">{label}</dt><dd className="mt-1 text-slate-900">{children}</dd></div>;
}
