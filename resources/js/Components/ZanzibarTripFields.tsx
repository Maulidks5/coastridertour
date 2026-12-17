import { useEffect, useState, type ReactNode } from "react";
import { ArrowUpRight, CarFront } from "lucide-react";
import { GuestCountField } from "@/Components/GuestCountField";
import { formatSafariPrice } from "@/Components/SafariPackageCard";

export type TourPlan = {
  model: string;
  rate?: number | null;
  tiers?: (number | null)[];
  child?: number | null;
  infant_policy?: string;
  infant?: number | null;
};

export type PublicZanzibarPolicy = {
  shared: TourPlan;
  private: TourPlan;
  adult_age: number;
  child_age: number;
  collect_adult_ages: boolean;
  areas: string[];
  pickup_zones?: string[] | null;
  age_policy_verified?: boolean | null;
  extras: string[];
  max_guests: number | null;
};

export type Trip = {
  start_date: string;
  adults: number;
  children: number;
  infants: number;
  ages: string[];
  adult_ages: string[];
  experience: "shared" | "private";
  transfer: string;
  hotel_location: string;
  hotel: string;
  dropoff_location: string;
  vehicles: number;
  extras: string[];
};

export type Estimate = {
  currency: string;
  subtotal_minor: number | null;
  adults: number;
  children: number;
  infants: number;
  lines: { label: string; quantity: number; unit_minor: number; subtotal_minor: number }[];
  outstanding: string[];
};

export const defaultTrip: Trip = {
  start_date: "", adults: 2, children: 0, infants: 0, ages: [], adult_ages: [],
  experience: "shared", transfer: "none", hotel_location: "", hotel: "", dropoff_location: "", vehicles: 1, extras: [],
};

export function tripQuery(trip: Trip, policy: PublicZanzibarPolicy, quad: boolean, detailLink = false) {
  const query = new URLSearchParams({
    [detailLink ? "date" : "start_date"]: trip.start_date, adults: String(trip.adults), children: String(trip.children),
    infants: String(trip.infants), experience: trip.experience, transfer: trip.transfer,
    hotel_location: trip.hotel_location, dropoff_location: trip.dropoff_location,
    ...(detailLink && trip.hotel ? { hotel: trip.hotel } : {}),
  });
  if (quad || policy[trip.experience].model === "vehicle") query.set("vehicles", String(trip.vehicles));
  for (const key of ["ages", "adult_ages", "extras"] as const) {
    for (const value of trip[key]) query.append(`${key}[]`, value);
  }
  return query.toString();
}

export function useZanzibarEstimate(slug: string, trip: Trip, policy: PublicZanzibarPolicy | null, quad: boolean) {
  const previewZone = !trip.hotel_location ? policy?.pickup_zones?.[0] : undefined;
  const pendingAges = policy?.pickup_zones == null && trip.ages.some((age) => age === "");
  const preview = {
    ...trip,
    hotel_location: previewZone ?? trip.hotel_location,
    ...(pendingAges ? { children: 0, infants: 0, ages: [] } : {}),
  };
  // A partial group quote cannot safely show a price until its capacity is known.
  const query = policy && !trip.adult_ages.some((age) => age === "") && !(pendingAges && policy.max_guests != null)
    ? tripQuery(preview, policy, quad) : null;
  const [response, setResponse] = useState<{ query: string; estimate: Estimate | null; error: string | null } | null>(null);

  useEffect(() => {
    if (!query) return;
    const abort = new AbortController();
    const timer = window.setTimeout(async () => {
      try {
        const res = await fetch(`/tours/${encodeURIComponent(slug)}/estimate?${query}`, {
          signal: abort.signal, headers: { Accept: "application/json" },
        });
        const body = await res.json();
        setResponse(res.ok ? { query, estimate: body, error: null }
          : { query, estimate: null, error: body.message ?? "Prices will be confirmed in your quotation." });
      } catch {
        if (!abort.signal.aborted) setResponse({ query, estimate: null, error: "Prices will be confirmed in your quotation." });
      }
    }, 250);
    return () => { window.clearTimeout(timer); abort.abort(); };
  }, [slug, query]);

  return {
    ...(response?.query === query ? response : { estimate: null, error: null }),
    loading: query !== null && response?.query !== query,
    previewZone,
    pendingAges,
  };
}

export function ZanzibarTripFields({ tourSlug, trip, update, policy, quad, errors = {}, showBookingDetails = true, estimate }: {
  tourSlug: string;
  trip: Trip; update: (trip: Trip) => void; policy: PublicZanzibarPolicy; quad: boolean;
  errors?: Record<string, string | undefined>;
  showBookingDetails?: boolean;
  estimate?: ReactNode;
}) {
  const inclusive = policy.pickup_zones != null;
  const needsVehicles = quad || policy[trip.experience].model === "vehicle";
  const group = policy.shared.model === "group";
  const currentPlan = group ? policy.shared : policy[trip.experience];
  function set<K extends keyof Trip>(key: K, value: Trip[K]) { update({ ...trip, [key]: value }); }
  function counts(key: "children" | "infants", value: number) {
    if (inclusive) {
      update({ ...trip, children: value, infants: 0, ages: [] });
      return;
    }
    const children = key === "children" ? value : trip.children;
    const infants = key === "infants" ? value : trip.infants;
    update({ ...trip, children, infants, ages: [
      ...Array.from({ length: children }, (_, i) => i < trip.children ? trip.ages[i] ?? "" : ""),
      ...Array.from({ length: infants }, (_, i) => i < trip.infants ? trip.ages[trip.children + i] ?? "" : ""),
    ] });
  }

  const transferQuery = new URLSearchParams({
    tour: tourSlug,
    passengers: String(trip.adults + trip.children + trip.infants),
  });

  return <div className="grid min-w-0 gap-3">
    <GuestCountField label="Adults (18+)" min={1} max={30} value={trip.adults} onChange={(adults) => update({ ...trip, adults, adult_ages: policy.collect_adult_ages ? Array.from({ length: adults }, (_, i) => trip.adult_ages[i] ?? "") : [] })} error={errors.adults} />
    <div className="grid gap-3 min-[480px]:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
      <GuestCountField label={inclusive ? "Children" : "Children and teens"} min={0} max={20} value={trip.children} onChange={(n) => counts("children", n)} error={errors.children} />
      {!inclusive && <GuestCountField label="Infants" min={0} max={20} value={trip.infants} onChange={(n) => counts("infants", n)} error={errors.infants} />}
    </div>
    {(!inclusive && (trip.ages.length > 0 || policy.collect_adult_ages)) && <div className="grid grid-cols-2 gap-2">
      {[...trip.ages, ...trip.adult_ages].map((age, index) => {
        const minor = index < trip.ages.length;
        const key = minor ? "ages" : "adult_ages";
        const i = minor ? index : index - trip.ages.length;
        const label = !minor ? `Adult ${i + 1}` : i < trip.children ? `Child ${i + 1}` : `Infant ${i - trip.children + 1}`;
        return <Field key={label} label={`${label} age on travel date`} error={errors[`${key}.${i}`]}>
          <input required type="number" inputMode="numeric" min={minor ? 0 : 18} max={minor ? 17 : 120} value={age}
            onChange={(e) => set(key, trip[key].map((v, j) => j === i ? e.target.value : v))} className={control} />
        </Field>;
      })}
    </div>}
    {(errors.ages || errors.adult_ages) && <p role="alert" className="text-sm text-rose-800">{errors.ages || errors.adult_ages}</p>}
    {policy.pickup_zones != null && <Field label="Hotel area" error={errors.hotel_location}><select required={showBookingDetails} className={control} value={trip.hotel_location} onChange={(e) => set("hotel_location", e.target.value)}><option value="">Choose an area</option>{policy.areas.map((area) => <option key={area}>{area}</option>)}</select></Field>}
    {needsVehicles && <Field label="Quads required" error={errors.vehicles}><input type="number" required min={1} max={50} inputMode="numeric" value={trip.vehicles} onChange={(e) => set("vehicles", Number(e.target.value))} className={control} /></Field>}
    {estimate}
    {showBookingDetails && <Field label="Preferred travel date" error={errors.start_date}><input type="date" required value={trip.start_date} onChange={(e) => set("start_date", e.target.value)} className={control} /></Field>}
    {showBookingDetails && policy.pickup_zones != null && <Field label="Hotel name" error={errors.hotel}><input className={control} required maxLength={150} value={trip.hotel} onChange={(e) => set("hotel", e.target.value)} /></Field>}
    {!inclusive && <details className="rounded-xl border border-slate-200 px-3 py-2" open={trip.transfer !== "none" || trip.experience === "private" && !group || !!(errors.transfer || errors.dropoff_location) || undefined}>
      <summary className="cursor-pointer text-sm font-semibold">Tour options (optional)</summary>
      <div className="mt-3 grid gap-3">
        {!group && <Field label="Experience preference" error={errors.experience}><select className={control} value={trip.experience} onChange={(e) => set("experience", e.target.value as Trip["experience"])}><option value="shared">Shared</option><option value="private">Private</option></select></Field>}
        <Field label="Hotel pickup for this tour" error={errors.transfer}><select className={control} value={trip.transfer} onChange={(e) => set("transfer", e.target.value)}><option value="none">No transfer needed</option><option value="pickup">Pickup only</option><option value="dropoff">Drop-off only</option><option value="round_trip">Pickup and drop-off</option></select></Field>
        {policy.pickup_zones == null && trip.transfer !== "none" && <Field label="Hotel area" error={errors.hotel_location}><select className={control} value={trip.hotel_location} onChange={(e) => set("hotel_location", e.target.value)}><option value="">Choose an area</option>{policy.areas.map((area) => <option key={area}>{area}</option>)}</select></Field>}
        {["round_trip", "dropoff"].includes(trip.transfer) && <Field label="Drop-off area (if different)" error={errors.dropoff_location}><select className={control} value={trip.dropoff_location} onChange={(e) => set("dropoff_location", e.target.value)}><option value="">Use hotel area</option>{policy.areas.map((area) => <option key={area}>{area}</option>)}</select></Field>}
        {!!policy.extras.length && <fieldset className="grid gap-2 text-sm"><legend className="font-semibold">Optional activities</legend>
          {policy.extras.map((extra) => <label key={extra} className="flex items-center gap-2"><input type="checkbox" checked={trip.extras.includes(extra)} onChange={(e) => set("extras", e.target.checked ? [...trip.extras, extra] : trip.extras.filter((item) => item !== extra))} />{extra}</label>)}
        </fieldset>}
      </div>
    </details>}
    {!inclusive && <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
      <div className="flex items-center gap-2 font-semibold text-[var(--ocean)]">
        <CarFront size={18} aria-hidden="true" /> Need an airport or hotel transfer?
      </div>
      <a href={`/transfers?${transferQuery}#calculator`} target="_blank" rel="noopener noreferrer"
        aria-label="Check transfer prices (opens in a new tab)"
        className="inline-flex min-h-11 items-center gap-1 font-bold text-[var(--ocean)] underline underline-offset-4">
        Check transfer prices <ArrowUpRight size={16} aria-hidden="true" />
      </a>
    </div>}
    {!inclusive && currentPlan.infant_policy === "prohibited" && <p className="text-sm text-slate-700">Infants are ineligible for this experience.</p>}
  </div>;
}

export function EstimateBreakdown({ response, snapshot }: { response?: ReturnType<typeof useZanzibarEstimate>; snapshot?: Estimate | null }) {
  const estimate = snapshot ?? response?.estimate;
  return <div className="mt-4 border-t border-slate-200 pt-3 text-sm" aria-live="polite">
    <h3 className="font-bold text-[var(--ocean)]">Estimated subtotal</h3>
    {response?.error && <p className="mt-1 text-rose-800">{response.error}</p>}
    {estimate && <>
      <ul className="mt-2 grid gap-1">{estimate.lines.map((item) => <li key={item.label} className="flex justify-between gap-2">
        <span>{item.label} · {item.quantity} × {formatSafariPrice(item.unit_minor / 100, estimate.currency)}</span>
        <strong>{formatSafariPrice(item.subtotal_minor / 100, estimate.currency)}</strong>
      </li>)}</ul>
      {estimate.subtotal_minor !== null && <p className="mt-2 text-xl font-bold text-[var(--ocean)]">{formatSafariPrice(estimate.subtotal_minor / 100, estimate.currency)}</p>}
      {!!estimate.outstanding.length && <p className="mt-2 text-slate-700">To be confirmed in your quotation. {estimate.outstanding.join(", ")}.</p>}
    </>}
    {response?.previewZone && <p className="mt-1 text-slate-600">Based on {response.previewZone}. Choose your hotel area for the applicable rate.</p>}
    {response?.pendingAges && <p className="mt-1 text-slate-600">Enter the children’s ages to update the estimate.</p>}
    {response?.loading && <p className="mt-1 text-slate-600">Calculating…</p>}
  </div>;
}

export function zanzibarWhatsApp(title: string, trip: Trip, estimate?: Estimate | null, additional = "", inclusive = false) {
  return [
    `Hello Coast Rider, I’d like a quotation for ${title}.`,
    `Travel date: ${trip.start_date || "To be arranged"}`,
    `Travelers: ${estimate?.adults ?? trip.adults} adult-rate, ${estimate?.children ?? trip.children} children${inclusive ? "" : `, ${estimate?.infants ?? trip.infants} infants`}`,
    trip.ages.some(Boolean) && `Ages on travel date: ${trip.ages.filter(Boolean).join(", ")}`,
    ...estimate?.lines.map((item) => `${item.label}: ${item.quantity} × ${formatSafariPrice(item.unit_minor / 100, estimate.currency)}`) ?? [],
    `Estimated subtotal: ${estimate?.subtotal_minor != null ? formatSafariPrice(estimate.subtotal_minor / 100, estimate.currency) : "To be confirmed"}`,
    inclusive ? "Hotel transfers, listed activities and entrance fees included." : `Hotel transfer: ${trip.transfer.replaceAll("_", " ")}`,
    trip.hotel && `Hotel: ${trip.hotel}`,
    trip.hotel_location && `Hotel area: ${trip.hotel_location}`,
    trip.dropoff_location && `Drop-off area: ${trip.dropoff_location}`,
    `Outstanding: ${estimate?.outstanding.join(", ") || "Final availability and price"}`,
    additional && `Additional requests: ${additional}`,
  ].filter(Boolean).join("\n");
}

export const control = "min-w-0 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base font-normal";
export function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
  return <label className="grid min-w-0 gap-1.5 text-sm font-semibold">{label}{children}{error && <span role="alert" className="text-rose-800">{error}</span>}</label>;
}
