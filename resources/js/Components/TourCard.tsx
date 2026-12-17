import { Link } from "./AppLink";
import { Clock, MapPin, Plane, Star, Users } from "lucide-react";
import type { TourCardData } from "@/types/tour";

export function TourCard({ tour, compact = false }: { tour: TourCardData; compact?: boolean }) {
    const isSafari = tour.experienceType === "safari";
    const safari = tour.safariSummary;
    const flightLabel = safari?.flights && {
        included: "Flights included from Zanzibar",
        excluded: "Flights not included",
        confirm: "Ask about flights",
    }[safari.flights];
    const groupLimit = tour.pricing?.fixedGroupGuestLimit;
    const rates = tour.pricing?.perAdultRates;
    const privateOnly = tour.pricing?.sharedAvailable === false && tour.pricing.privateAvailable;
    const priceUnit = tour.pricingUnit ? `Starting from / ${tour.pricingUnit}` : groupLimit ? `Per group · up to ${groupLimit} guests` : rates ? "From per adult · 4+ adults" : privateOnly ? "From per group" : "From per person";
    const money = new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: tour.currency,
        maximumFractionDigits: 2,
        minimumFractionDigits: 0,
    });
    return (
        <article className="group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl">
            <div className={`relative overflow-hidden ${compact ? "aspect-[16/9]" : "aspect-[4/3]"}`}>
                <img
                    src={tour.image}
                    alt={tour.title}
                    loading="lazy"
                    decoding="async"
                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                />
                {!compact && tour.category && <span className="absolute left-3 top-3 rounded-full bg-[var(--ocean)] px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm">{tour.category}</span>}
                {tour.reviewsCount > 0 && (
                    <span className="absolute top-3 right-3 flex items-center gap-1 rounded-full bg-[var(--gold)] px-2.5 py-1 text-xs font-bold text-foreground">
                        <Star className="h-3 w-3 fill-current" /> {tour.rating}
                    </span>
                )}
            </div>
            <div className="flex flex-1 flex-col p-4">
                <h3 className="font-display text-lg font-bold leading-snug text-foreground">
                    {tour.title}
                </h3>
                {!compact && !safari && <p className="mt-2 line-clamp-2 text-xs leading-5 text-muted-foreground">
                    {tour.description}
                </p>}
                <div className={`mt-3 flex min-w-0 flex-wrap items-center gap-3 text-xs text-muted-foreground ${safari || compact ? "mb-3" : ""}`}>
                    <span className="inline-flex items-center gap-1">
                        <Clock className="h-3.5 w-3.5" /> {tour.duration}
                    </span>
                    {!compact && <span className="inline-flex min-w-0 items-center gap-1 truncate">
                        <MapPin className="h-3.5 w-3.5 shrink-0" />{" "}
                        <span className="truncate">{tour.location}</span>
                    </span>}
                    {!compact && (flightLabel ? <span className="inline-flex w-full items-center gap-1 font-semibold text-[var(--ocean)]">
                        <Plane aria-hidden="true" className="h-3.5 w-3.5 shrink-0" /> {flightLabel}
                    </span> : <span className="inline-flex items-center gap-1"><Users className="h-3.5 w-3.5" /> {isSafari ? "Private planning" : "Small groups"}</span>)}
                </div>
                <div className={`mt-auto flex items-end justify-between gap-3 border-t border-slate-100 pt-3 ${safari || compact ? "flex-wrap" : ""}`}>
                    {safari ? <div>
                        {tour.price > 0 ? <>
                            <p className="font-display text-xl font-extrabold text-[var(--ocean)]">From {money.format(tour.price)}</p>
                            <p className="text-xs text-muted-foreground">Per person</p>
                        </> : compact ? <span className="text-sm font-semibold text-[var(--ocean)]">Price on request</span> : <Link to={`/contact?safari=${encodeURIComponent(tour.slug)}`} className="inline-flex min-h-11 items-center text-sm font-bold text-[var(--ocean)] underline underline-offset-4">Request a Quote</Link>}
                    </div> : <div>{tour.price > 0 && <p className="text-[10px] text-muted-foreground">{priceUnit}</p>}<p className="font-display text-xl font-extrabold text-[var(--ocean)]">{tour.price > 0 ? money.format(tour.price) : "Request quote"}</p>{tour.groupCapacity != null && <p className="text-xs text-slate-600">Up to {tour.groupCapacity} participants</p>}{tour.adultMinimum != null && <p className="text-xs text-slate-600">Based on {tour.adultMinimum}{tour.adultMinimum >= 4 ? "+" : ""} adult{tour.adultMinimum === 1 ? "" : "s"}</p>}</div>}
                    <Link to={`${isSafari ? "/safaris" : "/tours"}/${tour.slug}`} aria-label={compact ? `View ${tour.title}` : undefined} className={`inline-flex shrink-0 items-center justify-center rounded-lg bg-[var(--ocean)] px-4 py-2.5 text-xs font-bold text-white transition hover:brightness-110 ${safari || compact ? "min-h-11" : ""}`}>{isSafari ? "View Safari" : "View Details"}</Link>
                </div>
            </div>
        </article>
    );
}
