import { Link, useForm } from "@inertiajs/react";
import type { FormEvent, ReactNode } from "react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminPageHeader } from "@/Components/AdminUi";

type Flight = {
    reference: string; name: string; email: string; phone: string | null;
    origin: string; destination: string; trip_type: string; departure_date: string; return_date: string | null;
    adults: number; children: number; infants: number; cabin_label: string; notes: string | null;
    status: string; quote_total: string | null; quote_currency: string | null; quote_expiry_input: string | null;
    quote_details: string | null; booking_reference: string | null; ticket_details: string | null; admin_notes: string | null;
};

const inputClass = "mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20";

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return <label className="block text-sm font-bold">{label}{children}
        {error && <span className="mt-1 block font-normal text-red-700">{error}</span>}
    </label>;
}

export default function Show({ flight, statuses }: { flight: Flight; statuses: Record<string, string> }) {
    const form = useForm({
        status: flight.status, quote_total: flight.quote_total ?? "", quote_currency: flight.quote_currency ?? "",
        quote_expires_at: flight.quote_expiry_input ?? "", quote_details: flight.quote_details ?? "",
        booking_reference: flight.booking_reference ?? "", ticket_details: flight.ticket_details ?? "", admin_notes: flight.admin_notes ?? "",
    });

    function save(event: FormEvent) {
        event.preventDefault();
        form.patch(`/admin/flight-enquiries/${flight.reference}`);
    }

    return <AdminLayout title={flight.reference}>
        <AdminPageHeader eyebrow="Flight enquiries" title={`${flight.origin} → ${flight.destination}`} description={flight.reference}
            actions={<Link className="text-sm font-bold text-primary underline" href="/admin/flight-enquiries">All flight enquiries</Link>} />
        <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
            <section className="self-start rounded-2xl border bg-white p-6">
                <h2 className="text-lg font-extrabold">Request details</h2>
                <dl className="mt-4 grid gap-4 text-sm">
                    <div><dt className="font-bold">Traveller</dt><dd>{flight.name}</dd></div>
                    <div><dt className="font-bold">Email</dt><dd><a className="break-all text-primary underline" href={`mailto:${flight.email}`}>{flight.email}</a></dd></div>
                    {flight.phone && <div><dt className="font-bold">Phone / WhatsApp</dt><dd>{flight.phone}</dd></div>}
                    <div><dt className="font-bold">Travel dates</dt><dd>{flight.departure_date.slice(0, 10)}{flight.return_date ? ` to ${flight.return_date.slice(0, 10)}` : " (one way)"}</dd></div>
                    <div><dt className="font-bold">Passengers</dt><dd>{flight.adults} adult(s), {flight.children} child(ren), {flight.infants} infant(s)</dd></div>
                    <div><dt className="font-bold">Cabin</dt><dd>{flight.cabin_label}</dd></div>
                    {flight.notes && <div><dt className="font-bold">Travel preferences</dt><dd className="whitespace-pre-wrap break-words">{flight.notes}</dd></div>}
                </dl>
            </section>
            <form onSubmit={save} className="space-y-5 rounded-2xl border bg-white p-6">
                <h2 className="text-lg font-extrabold">Quote and ticketing</h2>
                <Field label="Status" error={form.errors.status}><select className={inputClass} value={form.data.status} onChange={e => form.setData("status", e.target.value)}>
                    {Object.entries(statuses).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                </select></Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Total fare" error={form.errors.quote_total}><input className={inputClass} type="number" min="0.01" step="0.01" value={form.data.quote_total} onChange={e => form.setData("quote_total", e.target.value)} /></Field>
                    <Field label="Currency code" error={form.errors.quote_currency}><input className={inputClass} placeholder="USD" maxLength={3} value={form.data.quote_currency} onChange={e => form.setData("quote_currency", e.target.value.toUpperCase())} /></Field>
                </div>
                <Field label="Quote expiry (EAT)" error={form.errors.quote_expires_at}><input className={inputClass} type="datetime-local" value={form.data.quote_expires_at} onChange={e => form.setData("quote_expires_at", e.target.value)} /></Field>
                <Field label="Itinerary, baggage and fare conditions" error={form.errors.quote_details}><textarea className={inputClass} rows={4} maxLength={5000} value={form.data.quote_details} onChange={e => form.setData("quote_details", e.target.value)} /></Field>
                <Field label="Airline booking reference" error={form.errors.booking_reference}><input className={inputClass} maxLength={40} value={form.data.booking_reference} onChange={e => form.setData("booking_reference", e.target.value)} /></Field>
                <Field label="Issued ticket numbers or provider reference" error={form.errors.ticket_details}><textarea className={inputClass} rows={2} maxLength={3000} value={form.data.ticket_details} onChange={e => form.setData("ticket_details", e.target.value)} /></Field>
                <Field label="Internal notes" error={form.errors.admin_notes}><textarea className={inputClass} rows={3} maxLength={5000} value={form.data.admin_notes} onChange={e => form.setData("admin_notes", e.target.value)} /></Field>
                <p className="text-sm text-slate-600">Saving updates the office record. Send the quote or e-ticket to the traveller separately.</p>
                <button disabled={form.processing} className="rounded-xl bg-[var(--ocean)] px-5 py-3 text-sm font-bold text-white hover:bg-primary disabled:opacity-60">Save changes</button>
            </form>
        </div>
    </AdminLayout>;
}
