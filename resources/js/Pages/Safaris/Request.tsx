import { type FormEvent, type ReactNode } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import { ArrowLeft, MessageCircle } from "lucide-react";
import { Navbar } from "@/Components/Navbar";
import { Footer } from "@/Components/Footer";
import { defaultTrip, EstimateBreakdown, useZanzibarEstimate, ZanzibarTripFields, zanzibarWhatsApp, type PublicZanzibarPolicy, type Trip } from "@/Components/ZanzibarTripFields";
import { GuestCountField } from "@/Components/GuestCountField";
import { formatSafariPrice, safariPriceDisclaimer, safariExperienceLabels, type SafariRates, zanzibarPriceDisclaimer } from "@/Components/SafariPackageCard";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";

type Props = {
  zanzibar?: boolean;
  submissionKey: string;
  tour: { slug: string; title: string; duration: string; location: string; departure_location: string | null; pricing_unit?: "person" | "quad" | "group" | null; price: number | string; currency: string; cover_image_path: string | null };
  pricingPolicy?: PublicZanzibarPolicy | null;
  safariRates?: SafariRates;
  defaults: Partial<Trip> & { date: string; adults: number; children: number };
};

export default function SafariRequest({ tour, defaults, submissionKey, zanzibar = false, pricingPolicy = null, safariRates = {} }: Props) {
  const site = useSiteConfig();
  const unit = tour.pricing_unit ?? "person";
  const quad = zanzibar && unit === "quad";
  const form = useForm({
    ...defaultTrip, ...defaults, start_date: defaults.date,
    ages: Array.from({ length: defaults.children + (defaults.infants ?? 0) }, (_, i) => String(defaults.ages?.[i] ?? "")),
    adult_ages: pricingPolicy?.collect_adult_ages ? Array.from({ length: defaults.adults }, (_, i) => String(defaults.adult_ages?.[i] ?? "")) : [],
    tour_slug: tour.slug, submission_key: submissionKey, name: "", email: "", whatsapp: "",
    dropoff_details: "", dietary: "", activity_request: "", participants: "",
    notes: "", consent: false, website: "",
  });
  const { data, errors, setData } = form;
  const response = useZanzibarEstimate(tour.slug, data, pricingPolicy, quad);
  const price = Number(tour.price);
  const safariOptions = Object.keys(safariRates) as Array<keyof SafariRates>;
  const safariRate = safariRates[data.experience];
  const guests = data.adults;
  const safariTotal = safariRate == null ? null : Math.round(safariRate * 100) * guests / 100;
  const message = pricingPolicy
    ? zanzibarWhatsApp(tour.title, data, !response.pendingAges && (data.hotel_location || !pricingPolicy.pickup_zones) ? response.estimate : null, [data.dropoff_details, data.dietary, data.activity_request, data.notes].filter(Boolean).join("; "), pricingPolicy.pickup_zones != null)
    : `Hello Coast Rider, I’d like a quote for ${tour.title} (${safariExperienceLabels[data.experience]}, ${guests} traveller${guests === 1 ? "" : "s"})${safariTotal == null ? "" : ` with an estimated total of ${formatSafariPrice(safariTotal, tour.currency)}`}.`;

  function submit(event: FormEvent) {
    event.preventDefault();
    if (pricingPolicy) {
      form.transform((fields) => ({
        ...fields,
        vehicles: quad || pricingPolicy[fields.experience].model === "vehicle" ? fields.vehicles : null,
        participants: quad || pricingPolicy[fields.experience].model === "vehicle" ? fields.adults + fields.children + fields.infants : null,
      }));
    } else if (!zanzibar) {
      form.transform(({ children, ages, infants, adult_ages, ...fields }) => fields);
    }
    form.post(zanzibar ? "/tour-requests" : "/safari-requests", { preserveScroll: true });
  }

  return (
    <>
      <Head title={`Request a Quote for ${tour.title}`}><meta head-key="robots" name="robots" content="noindex,nofollow" /></Head>
      <Navbar />
      <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <Link href={`/${zanzibar ? "tours" : "safaris"}/${tour.slug}`} className="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-[var(--ocean)]"><ArrowLeft size={16} aria-hidden="true" /> {zanzibar ? "Back to tour" : "Back to safari"}</Link>
        <h1 className="mb-5 mt-3 font-display text-4xl font-extrabold text-[var(--ocean)]">Request a Quote</h1>
        <div className="grid items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
          <aside className="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 lg:sticky lg:top-32">
            {tour.cover_image_path && <img src={tour.cover_image_path} alt="" className={`aspect-[2/1] w-full object-cover ${pricingPolicy ? "hidden lg:block" : ""}`} />}
            <div className="p-5">
              <h2 className="text-xl font-bold text-[var(--ocean)]">{tour.title}</h2>
              <p className="mt-2 text-sm text-slate-700">{tour.duration}{tour.departure_location ? ` · From ${tour.departure_location}` : ""}</p>
              {price > 0 && <p className="mt-3 font-bold text-[var(--ocean)]">Starting from {formatSafariPrice(price, tour.currency)} / {unit}</p>}
              <p className="mt-3 text-sm leading-relaxed text-slate-600">{zanzibar ? zanzibarPriceDisclaimer : safariPriceDisclaimer}</p>
              {pricingPolicy && <><p className="mt-2 text-sm text-slate-700">{pricingPolicy.pickup_zones != null ? "Includes hotel pickup and return, listed activities and entrance fees." : "Hotel transfers and unconfirmed additional services are quoted separately."}</p></>}
              {site.whatsappNumber && <a href={getWhatsAppLink(message, site)} target="_blank" rel="noopener noreferrer" className="mt-3 inline-flex min-h-11 items-center gap-2 font-semibold text-green-800 underline"><MessageCircle size={17} aria-hidden="true" /> Ask on WhatsApp</a>}
            </div>
          </aside>
          <form onSubmit={submit} className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-2 sm:p-6">
            <Field label="Full name" error={errors.name}><input required maxLength={120} autoComplete="name" value={data.name} onChange={(e) => setData("name", e.target.value)} className={input} /></Field>
            <Field label="Email address" error={errors.email}><input type="email" required maxLength={190} autoComplete="email" value={data.email} onChange={(e) => setData("email", e.target.value)} className={input} /></Field>
            <Field label="Phone or WhatsApp number" error={errors.whatsapp}><input type="tel" required minLength={7} maxLength={40} autoComplete="tel" placeholder="+255 …" value={data.whatsapp} onChange={(e) => setData("whatsapp", e.target.value)} className={input} /></Field>
            {!zanzibar && safariOptions.length > 1 && <Field label="Safari option" error={errors.experience}>
              <select value={data.experience} onChange={(e) => setData("experience", e.target.value as keyof SafariRates)} className={input}>
                {safariOptions.map((experience) => <option key={experience} value={experience}>{safariExperienceLabels[experience]}</option>)}
              </select>
            </Field>}
            {pricingPolicy ? <div className="sm:col-span-2">
              <ZanzibarTripFields tourSlug={tour.slug} trip={data} update={(trip) => setData({ ...data, ...trip })} policy={pricingPolicy} quad={quad} errors={errors} estimate={<EstimateBreakdown response={response} />} />
              {quad && <p className="mt-2 text-sm text-slate-700">{data.adults + data.children + data.infants} participants. Occupancy, ages and driver eligibility are confirmed with the operator.</p>}
              {pricingPolicy.pickup_zones == null && data.transfer !== "none" && <div className="mt-3 grid gap-3 sm:grid-cols-2">
                {pricingPolicy.pickup_zones == null && <Field label="Hotel name" error={errors.hotel}><input required maxLength={150} value={data.hotel} onChange={(e) => setData("hotel", e.target.value)} className={input} /></Field>}
                <Field label="Drop-off address (if different)" error={errors.dropoff_details}><input maxLength={150} value={data.dropoff_details} onChange={(e) => setData("dropoff_details", e.target.value)} className={input} /></Field>
              </div>}
            </div> : <>
              <Field label="Preferred travel date" error={errors.start_date}><input type="date" required value={data.start_date} onChange={(e) => setData("start_date", e.target.value)} className={input} /></Field>
              <GuestCountField label={zanzibar ? "Adults" : "Travellers"} min={1} max={30} value={data.adults} onChange={(value) => setData("adults", value)} error={errors.adults} />
              {zanzibar && <GuestCountField label="Children" min={0} max={20} value={data.children} onChange={(value) => setData("children", value)} error={errors.children} />}
            </>}
            {zanzibar && <details className="sm:col-span-2" open={errors.dietary || errors.activity_request ? true : undefined}>
              <summary className="cursor-pointer text-sm font-semibold">Additional requests (optional)</summary>
              <div className="mt-3 grid gap-3">
              <Field label="Dietary requirements (optional)" error={errors.dietary}><textarea maxLength={500} value={data.dietary} onChange={(e) => setData("dietary", e.target.value)} className={input} /></Field>
              {(unit === "group" || pricingPolicy?.pickup_zones == null) && <Field label={unit === "group" ? "Preferred destinations and interests" : "Additional activities (optional)"} error={errors.activity_request}><textarea maxLength={500} value={data.activity_request} onChange={(e) => setData("activity_request", e.target.value)} className={input} /></Field>}
              </div>
            </details>}
            <div className="sm:col-span-2"><Field label="Special requests (optional)" error={errors.notes}><textarea rows={3} maxLength={2000} value={data.notes} onChange={(e) => setData("notes", e.target.value)} className={input} /></Field></div>
            <input type="hidden" value={data.website} />
            <label className="flex items-start gap-2 text-sm text-slate-700 sm:col-span-2"><input type="checkbox" required className="mt-1" checked={data.consent} onChange={(e) => setData("consent", e.target.checked)} /> I agree to be contacted about this quote request.</label>
            {errors.consent && <p role="alert" className="text-sm text-rose-700 sm:col-span-2">{errors.consent}</p>}
            {!zanzibar && safariTotal != null && safariRate != null && <div aria-live="polite" className="rounded-xl bg-slate-50 p-4 text-sm sm:col-span-2">
              <p>{safariExperienceLabels[data.experience]} · {guests} {guests === 1 ? "traveller" : "travellers"} × {formatSafariPrice(safariRate, tour.currency)}</p>
              <p className="mt-1 font-bold text-[var(--ocean)]">Estimated total {formatSafariPrice(safariTotal, tour.currency)}</p>
            </div>}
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
