import { zanzibarPhotoSources } from "@/Components/SafariGallery";
import { Link } from "@inertiajs/react";
import { ArrowRight, Clock, MapPin, Plane, TentTree } from "lucide-react";
import type { TourCardData } from "@/types/tour";

export const zanzibarPriceDisclaimer = "Prices are quoted in USD and depend on group size, travel dates, availability and selected services. Final pricing will be confirmed in your personalized quotation.";

export const safariPriceDisclaimer = "Rates are per person. We’ll confirm availability and the final price in your quote.";
export const safariExperienceLabels = { shared: "Shared safari", private: "Private safari" } as const;
export type SafariRates = Partial<Record<keyof typeof safariExperienceLabels, number | null>>;

export function formatSafariPrice(price: number, currency: string) {
  return new Intl.NumberFormat("en-US", { style: "currency", currency, minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(price);
}

export function SafariPackageCard({ tour, heading: Heading = "h2" }: { tour: TourCardData; heading?: "h2" | "h3" }) {
  const zanzibar = Boolean(tour.pricingUnit);

  return (
    <article className="flex h-full min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
      <img src={tour.image} srcSet={zanzibarPhotoSources(tour.image)} sizes="(max-width: 639px) 100vw, (max-width: 1023px) 50vw, 400px" alt="" loading="lazy" decoding="async" className="aspect-[16/10] w-full object-cover" />
      <div className="flex flex-1 flex-col p-5">
        <Heading className="font-display text-xl font-bold text-[var(--ocean)]">{tour.title}</Heading>
        <div className="mb-5 mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm text-slate-600">
          <span className="inline-flex items-center gap-1.5"><Clock size={16} aria-hidden="true" />{tour.duration}</span>
          {zanzibar && <span className="inline-flex items-center gap-1.5"><MapPin size={16} aria-hidden="true" />{tour.location}</span>}
          {zanzibar && tour.category && <span className="inline-flex items-center gap-1.5">{tour.category}</span>}
          {tour.departure && <span className="inline-flex items-center gap-1.5"><MapPin size={16} aria-hidden="true" />From {tour.departure}</span>}
          {tour.safariType && <span className="inline-flex basis-full items-center gap-1.5"><SafariTypeIcon type={tour.safariType} />{tour.safariType}</span>}
        </div>
        <div className="mt-auto flex flex-wrap items-end justify-between gap-3 border-t border-slate-200 pt-4">
          {tour.price > 0 ? <div><p className="text-xs text-slate-600">Starting from</p><p className="text-xl font-bold text-[var(--ocean)]">{formatSafariPrice(tour.price, tour.currency)} <span className="text-xs font-medium text-slate-600">/ {tour.pricingUnit ?? "person"}</span></p>{tour.groupCapacity != null && <p className="text-xs text-slate-600">Up to {tour.groupCapacity} participants</p>}{tour.adultMinimum != null && <p className="text-xs text-slate-600">Based on {tour.adultMinimum}{tour.adultMinimum >= 4 ? "+" : ""} adult{tour.adultMinimum === 1 ? "" : "s"}</p>}</div> : <p className="text-sm font-semibold">Price on request</p>}
          <Link href={`/${zanzibar ? "tours" : "safaris"}/${tour.slug}`} aria-label={`View details for ${tour.title}`} className="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--ocean)] px-3 text-sm font-bold text-white hover:brightness-125">
            View Details <ArrowRight size={16} aria-hidden="true" />
          </Link>
        </div>
      </div>
    </article>
  );
}

export function SafariTypeIcon({ type }: { type: string }) {
  const Icon = type.toLowerCase().includes("fly-in") ? Plane : TentTree;
  return <Icon size={16} className="shrink-0" aria-hidden="true" />;
}
