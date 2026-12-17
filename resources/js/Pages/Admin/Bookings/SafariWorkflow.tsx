import { type FormEvent } from "react";
import { Link, useForm } from "@inertiajs/react";
import type { Estimate } from "@/Components/ZanzibarTripFields";

type Item = { description: string; amount_minor: number };
type Quote = {
  revision: number; amount_minor: number; currency: string; valid_until: string; items: Item[];
  inclusions: string; exclusions: string | null; terms: string | null; recipient: string | null;
};

export type SafariWorkflowData = {
  reference: string;
  status: string;
  canManage: boolean;
  email: string | null;
  quoteStatus: string | null;
  quotes: Quote[];
  payment: { currency: string | null; paid_minor: number; balance_minor: number; total_minor: number; status: string };
  payments: { amount_minor: number; method: string; reference: string; currency: string; recorded_at: string }[];
  events: { action: string; user_id: number | null; at: string; details: Record<string, unknown> }[];
  history: { reference: string; tour: string; status: string; date: string }[];
  team: { id: number; name: string }[];
  inclusions: string;
  exclusions: string;
};

const field = "grid gap-1 text-sm font-semibold text-slate-700";
const input = "w-full rounded-lg border border-slate-300 px-3 py-2 text-sm";
const button = "inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-[var(--ocean)] disabled:opacity-50";
const panel = "rounded-2xl border border-slate-200 bg-white p-5 sm:p-6";
const title = "font-display text-xl font-bold text-[var(--ocean)]";

function money(minor: number, currency: string) {
  return new Intl.NumberFormat("en-US", { style: "currency", currency }).format(minor / 100);
}

export function SafariWorkflow({ booking, estimate }: { booking: SafariWorkflowData; estimate?: Estimate | null }) {
  const latest = booking.quotes.at(-1);
  const base = `/admin/bookings/${booking.reference}`;
  const open = ["pending", "contacted"].includes(booking.status);
  const quoteForm = useForm({
    revision: latest?.revision ?? 0,
    valid_until: latest?.valid_until ?? "",
    currency: latest?.currency ?? "USD",
    recipient: latest?.recipient ?? booking.email ?? "",
    items: latest?.items.map((item) => ({ description: item.description, amount: (item.amount_minor / 100).toFixed(2) })) ?? [{ description: "", amount: "" }],
    inclusions: latest?.inclusions ?? booking.inclusions,
    exclusions: latest?.exclusions ?? booking.exclusions,
    terms: latest?.terms ?? "",
  });
  const quoteAction = useForm({ revision: latest?.revision ?? 0, resend: booking.quoteStatus === "sent" });
  const canEdit = open && booking.canManage && !["accepted", "queued"].includes(booking.quoteStatus ?? "");

  function saveQuote(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    quoteForm.post(`${base}/quotes`, { preserveScroll: true });
  }

  function useEnquiryEstimate() {
    if (!estimate?.lines.length) return;
    const hasDraftItems = quoteForm.data.items.some(({ description, amount }) => description.trim() || amount !== "");
    if (hasDraftItems && !confirm("Replace the current quote amounts and services with the enquiry estimate?")) return;

    quoteForm.setData({
      ...quoteForm.data,
      currency: estimate.currency,
      items: estimate.lines.map(({ label, quantity, subtotal_minor }) => ({
        description: quantity > 1 ? `${label} × ${quantity}` : label,
        amount: (subtotal_minor / 100).toFixed(2),
      })),
    });
  }

  const serviceRows = quoteForm.data.items.map((item, index) => <div key={index} className="grid gap-2 sm:grid-cols-[1fr_7rem_auto]">
    <label className={field}>Service<input className={input} required maxLength={160} value={item.description} onChange={(e) => quoteForm.setData("items", quoteForm.data.items.map((row, i) => i === index ? { ...row, description: e.target.value } : row))} /></label>
    <label className={field}>Amount<input className={input} required type="number" min="0" max="999999" step="0.01" value={item.amount} onChange={(e) => quoteForm.setData("items", quoteForm.data.items.map((row, i) => i === index ? { ...row, amount: e.target.value } : row))} /></label>
    {quoteForm.data.items.length > 1 && <button type="button" aria-label={`Remove service ${index + 1}`} className={`${button} self-end`} onClick={() => quoteForm.setData("items", quoteForm.data.items.filter((_, i) => i !== index))}>Remove</button>}
  </div>);
  const addService = <button type="button" className={`${button} justify-self-start`} disabled={quoteForm.data.items.length >= 20} onClick={() => quoteForm.setData("items", [...quoteForm.data.items, { description: "", amount: "" }])}>Add service</button>;
  const recipient = <label className={field}>Quote email recipient<input type="email" className={input} maxLength={190} value={quoteForm.data.recipient} onChange={(e) => quoteForm.setData("recipient", e.target.value)} /></label>;
  const quoteDetails = <>
    <label className={field}>Included services<textarea className={input} required maxLength={3000} rows={3} value={quoteForm.data.inclusions} onChange={(e) => quoteForm.setData("inclusions", e.target.value)} /></label>
    <label className={field}>Excluded services<textarea className={input} maxLength={3000} rows={2} value={quoteForm.data.exclusions} onChange={(e) => quoteForm.setData("exclusions", e.target.value)} /></label>
    <label className={field}>Terms<textarea className={input} maxLength={3000} rows={2} value={quoteForm.data.terms} onChange={(e) => quoteForm.setData("terms", e.target.value)} /></label>
  </>;
  const quoteEditor = <form onSubmit={saveQuote} className="mt-4 grid gap-3">
    {!latest && estimate && <div className="grid gap-2 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
      {estimate.outstanding.length > 0 && <p>Review before sending: {estimate.outstanding.join(", ")}.</p>}
      {estimate.lines.length > 0 && <button type="button" className={`${button} justify-self-start`} onClick={useEnquiryEstimate}>Use enquiry estimate</button>}
    </div>}
    <div className="grid gap-3 sm:grid-cols-2">
      <label className={field}>Currency<select className={input} value={quoteForm.data.currency} onChange={(e) => quoteForm.setData("currency", e.target.value)}>{["USD", "TZS", "EUR", "GBP"].map((currency) => <option key={currency}>{currency}</option>)}</select></label>
      <label className={field}>Valid through<input className={input} type="date" required value={quoteForm.data.valid_until} onChange={(e) => quoteForm.setData("valid_until", e.target.value)} /></label>
    </div>
    {recipient}
    {serviceRows}
    {addService}
    {quoteDetails}
    {Object.values(quoteForm.errors).map((error, index) => <p key={index} role="alert" className="text-sm text-rose-700">{error}</p>)}
    <button className={`${button} justify-self-start`} disabled={quoteForm.processing || (!!latest && !quoteForm.isDirty)}>{latest ? "Save new revision" : "Save quote draft"}</button>
  </form>;

  return (
    <>
      <section className={panel}>
        <h2 className={title}>Zanzibar tour quotation</h2>
        {latest && <p className="mt-2 text-sm text-slate-600">Revision {latest.revision} · {booking.quoteStatus} · {money(latest.amount_minor, latest.currency)} · Valid through {latest.valid_until}</p>}
        {booking.canManage && latest && (
          <div className="mt-4 flex flex-wrap gap-2">
            <a href={`${base}/quotes/${latest.revision}/pdf`} className={button}>Quotation PDF</a>
            {open && latest.recipient && ["draft", "failed", "sent"].includes(booking.quoteStatus ?? "") && (
              <button className={button} type="button" disabled={quoteAction.processing || quoteForm.isDirty} onClick={() => {
                const label = booking.quoteStatus === "sent" ? "Resend" : "Send";
                if (confirm(`${label} revision ${latest.revision} to ${latest.recipient}?`)) {
                  quoteAction.transform((data) => ({ ...data, resend: booking.quoteStatus === "sent" }));
                  quoteAction.post(`${base}/quotes/send`, { preserveScroll: true });
                }
              }}>{booking.quoteStatus === "sent" ? "Resend quote" : "Send quote"}</button>
            )}
            {open && booking.quoteStatus === "sent" && <button className={button} type="button" disabled={quoteAction.processing || quoteForm.isDirty} onClick={() => {
              if (confirm("Record that the guest agreed to this quotation?")) quoteAction.post(`${base}/quotes/accept`, { preserveScroll: true });
            }}>Record guest acceptance</button>}
          </div>
        )}
        {Object.values(quoteAction.errors).map((error) => <p key={error} role="alert" className="mt-2 text-sm text-rose-700">{error}</p>)}
        {canEdit && quoteEditor}
        {booking.canManage && booking.quotes.length > 1 && <details className="mt-4 text-sm"><summary className="cursor-pointer font-bold">Earlier quote revisions</summary><ul className="mt-2 grid gap-2">{booking.quotes.slice(0, -1).reverse().map((quote) => <li key={quote.revision}><a className="underline" href={`${base}/quotes/${quote.revision}/pdf`}>Revision {quote.revision} · {money(quote.amount_minor, quote.currency)}</a></li>)}</ul></details>}
      </section>

      <BookingPayments booking={booking} />

      <section className={panel}>
        <h2 className={title}>Booking history</h2>
        {!!booking.events.length && <ul className="mt-3 grid gap-2 text-sm">{booking.events.map((event, index) => (
          <li key={index}>{event.action} · {new Date(event.at).toLocaleString()} · {event.user_id ? booking.team.find(({ id }) => id === event.user_id)?.name ?? `Staff #${event.user_id}` : "Guest"}{typeof event.details.revision === "number" && ` · Revision ${event.details.revision}`}{typeof event.details.to === "string" && ` · ${event.details.from} → ${event.details.to}`}</li>
        ))}</ul>}
        {!!booking.history.length && <div className="mt-4"><h3 className="text-sm font-bold">Other bookings for this guest</h3><ul className="mt-2 grid gap-2 text-sm">{booking.history.map((entry) => <li key={entry.reference}><Link className="underline" href={`/admin/bookings/${entry.reference}`}>{entry.reference} · {entry.tour}</Link> · {entry.date} · {entry.status}</li>)}</ul></div>}
      </section>
    </>
  );
}


export function BookingPayments({ booking }: { booking: Pick<SafariWorkflowData, "reference" | "status" | "canManage" | "payment" | "payments"> }) {
  const base = `/admin/bookings/${booking.reference}`;
  const paymentForm = useForm({ amount: "", method: "cash", reference: "" });

  return (
    <section className={panel}>
        <h2 className={title}>Payments</h2>
        {booking.payment.currency && <p className="mt-2 text-sm text-slate-700">Paid {money(booking.payment.paid_minor, booking.payment.currency)} · Balance {money(booking.payment.balance_minor, booking.payment.currency)}</p>}
        {!!booking.payments.length && <ul className="mt-3 grid gap-2 text-sm">{booking.payments.map((payment) => <li key={payment.reference}>{money(payment.amount_minor, payment.currency)} · {payment.method} · {payment.reference}</li>)}</ul>}
        {booking.canManage && booking.payment.currency && booking.payment.balance_minor > 0 && ["confirmed", "completed"].includes(booking.status) && (
          <form onSubmit={(e) => { e.preventDefault(); paymentForm.post(`${base}/payments`, { preserveScroll: true, onSuccess: () => paymentForm.reset() }); }} className="mt-4 grid gap-3 sm:grid-cols-2">
            <label className={field}>Amount ({booking.payment.currency})<input className={input} type="number" step="0.01" min="0.01" max={booking.payment.balance_minor / 100} required value={paymentForm.data.amount} onChange={(e) => paymentForm.setData("amount", e.target.value)} /></label>
            <label className={field}>Method<select className={input} value={paymentForm.data.method} onChange={(e) => paymentForm.setData("method", e.target.value)}>{["cash", "card", "bank transfer", "mobile money", "other"].map((method) => <option key={method}>{method}</option>)}</select></label>
            <label className={field}>Payment reference<input className={input} required maxLength={120} value={paymentForm.data.reference} onChange={(e) => paymentForm.setData("reference", e.target.value)} /></label>
            <button className={`${button} self-end`} disabled={paymentForm.processing}>Record payment</button>
            {Object.values(paymentForm.errors).map((error) => <p key={error} role="alert" className="text-sm text-rose-700">{error}</p>)}
          </form>
        )}
      </section>
  );
}
