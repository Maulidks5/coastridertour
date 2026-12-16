import { type FormEvent, type ReactNode } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import { ArrowLeft, MessageCircle } from "lucide-react";
import { Navbar } from "@/Components/Navbar";
import { Footer } from "@/Components/Footer";
import { GuestCountField } from "@/Components/GuestCountField";
import { formatSafariPrice, safariPriceDisclaimer } from "@/Components/SafariPackageCard";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";

type Props = {
  submissionKey: string;
  tour: { slug: string; title: string; duration: string; location: string; departure_location: string | null; price: number | string; currency: string; cover_image_path: string | null };
  defaults: { date: string; adults: number; children: number };
};

export default function SafariRequest({ tour, defaults, submissionKey }: Props) {
  const site = useSiteConfig();
  const form = useForm({ tour_slug: tour.slug, submission_key: submissionKey, name: "", email: "", whatsapp: "", start_date: defaults.date, adults: defaults.adults, children: defaults.children, notes: "", consent: false, website: "" });
  const { data, errors, setData } = form;
  const price = Number(tour.price);
  const message = `Hello Coast Rider, I’d like a quote for ${tour.title}${price > 0 ? ` (starting at ${tour.currency} ${price.toLocaleString("en-US")} per person)` : ""}.`;

  function submit(event: FormEvent) {
    event.preventDefault();
    form.post("/safari-requests", { preserveScroll: true });
  }

  return (
    <>
      <Head title={`Request a Quote for ${tour.title}`}><meta head-key="robots" name="robots" content="noindex,nofollow" /></Head>
      <Navbar />
      <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <Link href={`/safaris/${tour.slug}`} className="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-[var(--ocean)]"><ArrowLeft size={16} aria-hidden="true" /> Back to safari</Link>
        <h1 className="mb-5 mt-3 font-display text-4xl font-extrabold text-[var(--ocean)]">Request a Quote</h1>
        <div className="grid items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
          <aside className="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
            {tour.cover_image_path && <img src={tour.cover_image_path} alt="" className="aspect-[2/1] w-full object-cover" />}
            <div className="p-5">
              <h2 className="text-xl font-bold text-[var(--ocean)]">{tour.title}</h2>
              <p className="mt-2 text-sm text-slate-700">{tour.duration}{tour.departure_location ? ` · From ${tour.departure_location}` : ""}</p>
              {price > 0 && <p className="mt-3 font-bold text-[var(--ocean)]">Starting from {formatSafariPrice(price, tour.currency)} / person</p>}
              <p className="mt-3 text-sm leading-relaxed text-slate-600">{safariPriceDisclaimer}</p>
              {site.whatsappNumber && <a href={getWhatsAppLink(message, site)} target="_blank" rel="noopener noreferrer" className="mt-3 inline-flex min-h-11 items-center gap-2 font-semibold text-green-800 underline"><MessageCircle size={17} aria-hidden="true" /> Ask on WhatsApp</a>}
            </div>
          </aside>
          <form onSubmit={submit} className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-2 sm:p-6">
            <Field label="Full name" error={errors.name}><input required maxLength={120} autoComplete="name" value={data.name} onChange={(e) => setData("name", e.target.value)} className={input} /></Field>
            <Field label="Email address" error={errors.email}><input type="email" required maxLength={190} autoComplete="email" value={data.email} onChange={(e) => setData("email", e.target.value)} className={input} /></Field>
            <Field label="Phone or WhatsApp number" error={errors.whatsapp}><input type="tel" required minLength={7} maxLength={40} autoComplete="tel" placeholder="+255 …" value={data.whatsapp} onChange={(e) => setData("whatsapp", e.target.value)} className={input} /></Field>
            <Field label="Preferred travel date" error={errors.start_date}><input type="date" required value={data.start_date} onChange={(e) => setData("start_date", e.target.value)} className={input} /></Field>
            <GuestCountField label="Adults" min={1} max={30} value={data.adults} onChange={(value) => setData("adults", value)} error={errors.adults} />
            <GuestCountField label="Children" min={0} max={20} value={data.children} onChange={(value) => setData("children", value)} error={errors.children} />
            <div className="sm:col-span-2"><Field label="Special requests (optional)" error={errors.notes}><textarea rows={3} maxLength={2000} value={data.notes} onChange={(e) => setData("notes", e.target.value)} className={input} /></Field></div>
            <input type="hidden" value={data.website} />
            <label className="flex items-start gap-2 text-sm text-slate-700 sm:col-span-2"><input type="checkbox" required className="mt-1" checked={data.consent} onChange={(e) => setData("consent", e.target.checked)} /> I agree to be contacted about this quote request.</label>
            {errors.consent && <p role="alert" className="text-sm text-rose-700 sm:col-span-2">{errors.consent}</p>}
            <button type="submit" disabled={form.processing} className="min-h-12 rounded-xl bg-[var(--ocean)] px-5 font-bold text-white disabled:opacity-60 sm:col-span-2">{form.processing ? "Sending…" : "Send Quote Request"}</button>
          </form>
        </div>
      </main>
      <Footer />
    </>
  );
}

const input = "min-w-0 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base font-normal";

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return <label className="grid min-w-0 gap-1.5 text-sm font-semibold">{label}{children}{error && <span role="alert" className="text-sm text-rose-700">{error}</span>}</label>;
}
