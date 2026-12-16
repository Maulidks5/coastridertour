import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, Check, Clock, MapPin, MessageCircle, X } from "lucide-react";
import { SafariGallery } from "@/Components/SafariGallery";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { formatSafariPrice, SafariPackageCard, SafariTypeIcon, safariPriceDisclaimer } from "@/Components/SafariPackageCard";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";
import type { TourCardData, TourDetailData } from "@/types/tour";

export default function SafariShow({ tour, relatedTours }: { tour: TourDetailData; relatedTours: TourCardData[] }) {
  const site = useSiteConfig();
  const price = tour.price > 0 ? formatSafariPrice(tour.price, tour.currency) : null;
  const message = `Hello Coast Rider, I’d like a quote for ${tour.title}${price ? ` (starting at ${tour.currency} ${tour.price.toLocaleString("en-US")} per person)` : ""}.`;
  const flies = tour.safariType?.toLowerCase().includes("fly-in");

  const quoteUrl = `/safaris/${tour.slug}/request`;
  const photos = [{ path: tour.image, alt: tour.imageAlt ?? "Wildlife and landscape in Tanzania" }, ...tour.images]
    .filter((photo, index, items) => items.findIndex(({ path }) => path === photo.path) === index);

  return (
    <>
      <Head title={`${tour.metaTitle ?? tour.title} | Coast Rider`}>
        <meta head-key="description" name="description" content={tour.metaDescription ?? tour.description} />
      </Head>
      <Navbar />
      <main className="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
        <Link href="/safaris" className="mb-5 inline-flex min-h-11 items-center gap-2 text-sm font-bold text-[var(--ocean)]"><ArrowLeft size={16} aria-hidden="true" /> All Safaris</Link>
        <header>
          <h1 className="font-display text-4xl font-extrabold tracking-tight text-[var(--ocean)] sm:text-5xl">{tour.title}</h1>
          <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-700">
            <span className="inline-flex items-center gap-2"><Clock size={16} aria-hidden="true" />{tour.duration}</span>
            {tour.departure && <span className="inline-flex items-center gap-2"><MapPin size={16} aria-hidden="true" />Departing from {tour.departure}</span>}
            {tour.safariType && <span className="inline-flex items-center gap-2"><SafariTypeIcon type={tour.safariType} />{tour.safariType}</span>}
          </div>
          <p className="mb-6 mt-2 text-sm text-slate-600">{tour.location}</p>
        </header>
        <SafariGallery key={tour.slug} photos={photos} />
        {tour.image.includes("/nyerere-three-day-safari/") && <p className="mt-2 text-sm text-slate-600">Gallery photos illustrate wildlife and river landscapes in Tanzania.</p>}
        <div className="mt-8 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]">
          <aside className="rounded-2xl border border-slate-200 bg-slate-50 p-5 lg:sticky lg:top-32 lg:max-h-[calc(100dvh-9rem)] lg:overflow-y-auto lg:col-start-2 lg:row-start-1 lg:p-6">
            <h2 className="text-sm font-semibold text-slate-700">{price ? "Starting from" : "Request a tailored price"}</h2>
            {price && <p className="mt-1 font-display text-4xl font-extrabold text-[var(--ocean)]">{price} <span className="text-sm font-medium text-slate-600">/ person</span></p>}
            <ul className="mt-4 space-y-2 text-sm text-slate-700">
              <li className="flex items-center gap-2"><Clock size={16} aria-hidden="true" />{tour.duration}</li>
              {tour.departure && <li className="flex items-center gap-2"><MapPin size={16} aria-hidden="true" />From {tour.departure}</li>}
              {tour.safariType && <li className="flex items-center gap-2"><SafariTypeIcon type={tour.safariType} />{tour.safariType}</li>}
            </ul>
            <p className="mt-3 text-sm leading-relaxed text-slate-600">{safariPriceDisclaimer}</p>
            {flies && <p className="mt-2 text-sm text-slate-600">Domestic flights are subject to availability.</p>}
            <Link href={quoteUrl} className="mt-5 flex min-h-12 items-center justify-center rounded-xl bg-[var(--ocean)] px-4 font-bold text-white hover:brightness-125">Request a Quote</Link>
            {site.whatsappNumber && <a href={getWhatsAppLink(message, site)} target="_blank" rel="noopener noreferrer" className="mt-3 flex min-h-12 items-center justify-center gap-2 rounded-xl border border-green-600 bg-white px-4 font-bold text-green-800">
              <MessageCircle size={18} aria-hidden="true" /> Ask on WhatsApp
            </a>}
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
          </div>
        </div>
        {!!relatedTours.length && <section className="mt-12 border-t border-slate-200 pt-8">
          <h2 className={heading}>Related Safaris</h2>
          <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {relatedTours.map((related) => <SafariPackageCard key={related.slug} tour={related} heading="h3" />)}
          </div>
        </section>}
      </main>
      <div className="pb-24 lg:pb-0"><Footer /></div>
      <div aria-label="Safari quote" className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white shadow-[0_-6px_18px_rgb(8_39_84/0.08)] lg:hidden">
        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
          {price && <div><p className="text-xs text-slate-600">Starting from</p><p className="text-lg font-bold text-[var(--ocean)]">{price} <span className="whitespace-nowrap text-xs font-medium text-slate-600">/ person</span></p></div>}
          <Link href={quoteUrl} className="ml-auto inline-flex min-h-11 items-center rounded-lg bg-[var(--ocean)] px-4 text-sm font-bold text-white">Request a Quote</Link>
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
    <ul className="mt-4 space-y-2.5 text-sm text-slate-700">
      {items.map((item) => <li key={item} className="flex gap-2"><Icon size={17} aria-hidden="true" className={`mt-0.5 shrink-0 ${included ? "text-green-700" : "text-rose-600"}`} />{item}</li>)}
    </ul>
  </section>;
}
