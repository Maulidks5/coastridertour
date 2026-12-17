import { useState } from "react";
import { defaultTrip, EstimateBreakdown, tripQuery, useZanzibarEstimate, ZanzibarTripFields, zanzibarWhatsApp, type PublicZanzibarPolicy } from "@/Components/ZanzibarTripFields";
import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, Check, Clock, MapPin, MessageCircle, X } from "lucide-react";
import { SafariGallery } from "@/Components/SafariGallery";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { TourCard } from "@/Components/TourCard";
import { formatSafariPrice, SafariPackageCard, SafariTypeIcon, safariPriceDisclaimer, safariExperienceLabels, type SafariRates, zanzibarPriceDisclaimer } from "@/Components/SafariPackageCard";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";
import type { TourCardData, TourDetailData } from "@/types/tour";

type Credit = { file: string; title: string; photographer: string; source: string; license: string; license_url: string; changes: string };

export default function SafariShow({ tour, relatedTours, zanzibar = false, pricingPolicy = null, safariRates = {}, imageCredits = [] }: { tour: TourDetailData; relatedTours: TourCardData[]; zanzibar?: boolean; pricingPolicy?: PublicZanzibarPolicy | null; safariRates?: SafariRates; imageCredits?: Credit[] }) {
  const site = useSiteConfig();
  const price = tour.price > 0 ? formatSafariPrice(tour.price, tour.currency) : null;
  const unit = tour.pricingUnit ?? "person";
  const catalogue = zanzibar ? "/tours" : "/safaris";
  const [trip, setTrip] = useState(() => ({ ...defaultTrip, experience: unit === "group" ? "private" as const : defaultTrip.experience, adult_ages: pricingPolicy?.collect_adult_ages ? ["", ""] : [] }));
  const response = useZanzibarEstimate(tour.slug, trip, pricingPolicy, unit === "quad");
  const plan = unit === "group" ? pricingPolicy?.shared : pricingPolicy?.[trip.experience];
  const message = pricingPolicy ? zanzibarWhatsApp(tour.title, trip, !response.pendingAges && (trip.hotel_location || !pricingPolicy.pickup_zones) ? response.estimate : null, "", pricingPolicy.pickup_zones != null) : `Hello Coast Rider, I’d like a quote for ${tour.title}${price ? ` (starting at ${tour.currency} ${tour.price.toLocaleString("en-US")} per ${unit})` : ""}.`;
  const flies = tour.safariType?.toLowerCase().includes("fly-in");

  const quoteUrl = `${catalogue}/${tour.slug}/request${pricingPolicy ? `?${tripQuery(trip, pricingPolicy, unit === "quad", true)}` : ""}`;
  const photos = [{ path: tour.image, alt: tour.imageAlt ?? (zanzibar ? tour.location : "Wildlife and landscape in Tanzania") }, ...tour.images]
    .filter((photo, index, items) => items.findIndex(({ path }) => path === photo.path) === index);

  const quoteActions = <>
    <Link href={quoteUrl} className="mt-4 flex min-h-12 items-center justify-center rounded-xl bg-[var(--ocean)] px-4 font-bold text-white hover:brightness-125">{unit === "group" ? "Request a Customized Itinerary" : "Request a Quote"}</Link>
            {site.whatsappNumber && <a href={getWhatsAppLink(message, site)} target="_blank" rel="noopener noreferrer" className="mt-3 flex min-h-12 items-center justify-center gap-2 rounded-xl border border-green-600 bg-white px-4 font-bold text-green-800">
              <MessageCircle size={18} aria-hidden="true" /> Ask on WhatsApp
            </a>}
  </>;

  return (
    <>
      <Head title={`${tour.metaTitle ?? tour.title} | Coast Rider`}>
        <meta head-key="description" name="description" content={tour.metaDescription ?? tour.description} />
      </Head>
      <Navbar />
      <main className="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
        <Link href={catalogue} className="mb-5 inline-flex min-h-11 items-center gap-2 text-sm font-bold text-[var(--ocean)]"><ArrowLeft size={16} aria-hidden="true" /> {zanzibar ? "All Tours" : "All Safaris"}</Link>
        <header>
          <h1 className="font-display text-4xl font-extrabold tracking-tight text-[var(--ocean)] sm:text-5xl">{tour.title}</h1>
          <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-700">
            <span className="inline-flex items-center gap-2"><Clock size={16} aria-hidden="true" />{tour.duration}</span>
            {zanzibar && tour.category && <span>{tour.category}</span>}
            {tour.departure && <span className="inline-flex items-center gap-2"><MapPin size={16} aria-hidden="true" />Departing from {tour.departure}</span>}
            {tour.safariType && <span className="inline-flex items-center gap-2"><SafariTypeIcon type={tour.safariType} />{tour.safariType}</span>}
          </div>
          <p className="mb-6 mt-2 text-sm text-slate-600">{tour.location}{tour.meetingLocation && <span className="mt-1 block"><strong>Meeting location</strong> {tour.meetingLocation}</span>}</p>
        </header>
        <SafariGallery key={tour.slug} photos={photos} label={zanzibar ? "Zanzibar tour" : "Safari"} />
        {zanzibar && (unit === "quad" || tour.slug === "jozani-forest-salaam-cave") &&
          <p className="mt-2 text-sm text-slate-600">Photos show Zanzibar scenery. Specific stops depend on your itinerary.</p>}
        {!!imageCredits.length && <details className="mt-2 text-xs text-slate-600">
          <summary className="cursor-pointer underline">Photo credits</summary>
          <ul className="mt-2 grid gap-2">{imageCredits.map((credit) => <li key={credit.file}><a className="underline" href={credit.source}>{credit.title}</a> by {credit.photographer}. <a className="underline" href={credit.license_url}>{credit.license}</a>. {credit.changes}.</li>)}</ul>
        </details>}
        {tour.image.includes("/nyerere-three-day-safari/") && <p className="mt-2 text-sm text-slate-600">Gallery photos illustrate wildlife and river landscapes in Tanzania.</p>}
        <div className="mt-8 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]">
          <aside className="rounded-2xl border border-slate-200 bg-slate-50 p-5 lg:sticky lg:top-32 lg:max-h-[calc(100dvh-9rem)] lg:overflow-y-auto lg:col-start-2 lg:row-start-1 lg:p-6">
            <h2 className="text-sm font-semibold text-slate-700">{price ? "Starting from" : "Request a tailored price"}</h2>
            {price && <p className="mt-1 font-display text-4xl font-extrabold text-[var(--ocean)]">{price} <span className="text-sm font-medium text-slate-600">/ {unit}</span></p>}
            {!zanzibar && price && <dl className="mt-3 grid gap-2 text-sm">
              {(Object.keys(safariRates) as Array<keyof SafariRates>).map((experience) => {
                const rate = safariRates[experience];
                return <div key={experience} className="flex flex-wrap justify-between gap-x-2">
                  <dt>{safariExperienceLabels[experience]}</dt>
                  <dd className="font-semibold">{rate == null ? "Price on request" : `${formatSafariPrice(rate, tour.currency)} / person`}</dd>
                </div>;
              })}
            </dl>}
            {tour.adultMinimum != null && <p className="mt-1 text-sm text-slate-700">Based on {tour.adultMinimum}{tour.adultMinimum >= 4 ? "+" : ""} adult{tour.adultMinimum === 1 ? "" : "s"}</p>}
            {tour.groupCapacity != null && <p className="mt-1 text-sm text-slate-700">Up to {tour.groupCapacity} participants</p>}
            <ul className="mt-4 space-y-2 text-sm text-slate-700">
              <li className="flex items-center gap-2"><Clock size={16} aria-hidden="true" />{tour.duration}</li>
              {zanzibar && tour.category && <span>{tour.category}</span>}
            {tour.departure && <li className="flex items-center gap-2"><MapPin size={16} aria-hidden="true" />From {tour.departure}</li>}
              {tour.safariType && <li className="flex items-center gap-2"><SafariTypeIcon type={tour.safariType} />{tour.safariType}</li>}
            </ul>
            <p className="mt-3 text-sm leading-relaxed text-slate-600">{zanzibar ? zanzibarPriceDisclaimer : safariPriceDisclaimer}</p>
            {pricingPolicy && <>
              {pricingPolicy.pickup_zones != null && <p className="mt-2 text-sm text-slate-700">Rate applies to {pricingPolicy.pickup_zones.join(", ") || "no configured hotel zones"}. Includes hotel pickup and return, listed activities and entrance fees.</p>}
              {plan?.model === "tiered" && <dl className="my-3 grid grid-cols-2 gap-2 text-sm">
                {plan.tiers?.map((rate, index) => <div key={index} className="rounded-lg border border-slate-200 bg-white p-2">
                  <dt>{["1 adult", "2 adults", "3 adults", "4+ adults"][index]}</dt>
                  <dd className="font-bold">{rate != null ? `${formatSafariPrice(Number(rate), tour.currency)} / adult` : "Quote required"}</dd>
                </div>)}
              </dl>}
              {(plan?.model === "tiered" || plan?.model === "fixed") && <p className="my-3 text-sm text-slate-700">
                Children{pricingPolicy.pickup_zones == null ? ` (${pricingPolicy.child_age}–${pricingPolicy.adult_age - 1})` : ""}: {plan.child != null ? formatSafariPrice(Number(plan.child), tour.currency) : "On request"}.
                {pricingPolicy.pickup_zones == null && ` Infants: ${plan.infant_policy === "free" ? "Free" : plan.infant_policy === "fixed" && plan.infant != null ? formatSafariPrice(Number(plan.infant), tour.currency) : plan.infant_policy === "prohibited" ? "Ineligible" : "On request"}.`}
              </p>}
              <ZanzibarTripFields tourSlug={tour.slug} trip={trip} update={setTrip} policy={pricingPolicy} quad={unit === "quad"} showBookingDetails={pricingPolicy.pickup_zones == null} estimate={<EstimateBreakdown response={response} />} />
              {quoteActions}
            </>}
            {flies && <p className="mt-2 text-sm text-slate-600">Domestic flights are subject to availability.</p>}
            {!pricingPolicy && quoteActions}
          </aside>
          <div className="min-w-0 space-y-8 lg:col-start-1 lg:row-start-1">
            <section><h2 className={heading}>Overview</h2><p className="mt-3 whitespace-pre-line leading-relaxed text-slate-700">{tour.fullDescription}</p></section>
            {!!tour.highlights.length && <section><h2 className={heading}>Highlights</h2><ul className="mt-3 list-disc space-y-2 pl-5 text-slate-700">{tour.highlights.map((item) => <li key={item}>{item}</li>)}</ul></section>}
            {!!tour.itinerary.length && <section>
              <h2 className={heading}>Suggested itinerary</h2>
              <ol className="ml-2 mt-5 space-y-0">
                {tour.itinerary.map((item, index) => <li key={index} className="relative border-l border-slate-200 pb-6 pl-6 last:border-transparent last:pb-0">
                  <span aria-hidden="true" className="absolute left-0 top-1.5 size-3 -translate-x-1/2 rounded-full border-2 border-white bg-[var(--gold)] ring-1 ring-[var(--ocean)]" />
                  {item.time && <p className="text-sm font-semibold text-[var(--ocean)]">{item.time}</p>}
                  <h3 className="mt-1 font-bold text-slate-900">{item.title}</h3>
                  <p className="mt-1 leading-relaxed text-slate-700">{item.description}</p>
                </li>)}
              </ol>
            </section>}
            <div className="grid gap-4 md:grid-cols-2">
              <Services title="What's Included" items={tour.included} included />
              <Services title="What's Excluded" items={tour.notIncluded} included={false} />
            </div>
            {tour.importantInformation && <section className="rounded-xl bg-slate-50 p-5"><h2 className={heading}>Important information</h2><p className="mt-3 whitespace-pre-line leading-relaxed text-slate-700">{tour.importantInformation}</p></section>}
          </div>
        </div>
        {!!relatedTours.length && <section className="mt-12 border-t border-slate-200 pt-8">
          <h2 className={heading}>{zanzibar ? "Related Tours" : "Related Safaris"}</h2>
          <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {relatedTours.map((related) => zanzibar && !related.pricingUnit
              ? <TourCard key={related.slug} tour={related} />
              : <SafariPackageCard key={related.slug} tour={related} heading="h3" />)}
          </div>
        </section>}
      </main>
      <div className="pb-24 lg:pb-0"><Footer /></div>
      <div aria-label={zanzibar ? "Zanzibar tour quote" : "Safari quote"} className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white shadow-[0_-6px_18px_rgb(8_39_84/0.08)] lg:hidden">
        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
          {price && <div><p className="text-xs text-slate-600">Starting from</p><p className="text-lg font-bold text-[var(--ocean)]">{price} <span className="whitespace-nowrap text-xs font-medium text-slate-600">/ {unit}</span></p></div>}
          <Link href={quoteUrl} className="ml-auto inline-flex min-h-11 items-center rounded-lg bg-[var(--ocean)] px-4 text-sm font-bold text-white">{unit === "group" ? "Request a Customized Itinerary" : "Request a Quote"}</Link>
        </div>
      </div>
    </>
  );
}

const heading = "font-display text-2xl font-bold text-[var(--ocean)]";

function Services({ title, items, included }: { title: string; items: string[]; included: boolean }) {
  const Icon = included ? Check : X;
  return <section className="rounded-xl border border-slate-200 p-4 sm:p-5">
    <h2 className={heading}>{title}</h2>
    {!items.length && <p className="mt-3 text-sm text-slate-700">To be confirmed in your quotation.</p>}
    <ul className="mt-4 space-y-2.5 text-sm text-slate-700">
      {items.map((item) => <li key={item} className="flex gap-2"><Icon size={17} aria-hidden="true" className={`mt-0.5 shrink-0 ${included ? "text-green-700" : "text-rose-600"}`} />{item}</li>)}
    </ul>
  </section>;
}
