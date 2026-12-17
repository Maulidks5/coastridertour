import { useEffect, useId, useRef, useState, type FormEvent, type ReactNode } from "react";
import { Head, useForm } from "@inertiajs/react";
import { ArrowRight, CarFront, Check, ChevronDown, MapPin, MessageCircle, Plane, Tags, Users, Van } from "lucide-react";
import { GuestCountField } from "@/Components/GuestCountField";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";

type Route = {
  id: number; type: string; pickup: string; destination: string; price: number | null; capacity: number;
  featured: boolean; image: string | null; description: string | null; itinerary: string | null;
};
type Place = { name: string; aliases: string[] };
type Quote = {
  pricing_mode: "STANDARD" | "ESTIMATED_SUBTOTAL" | "CUSTOM_QUOTE"; subtotal_minor: number | null; outstanding: string[];
  lines: { route_id: number; route: string; base_minor: number; total_minor: number; capacity: number }[];
};
type Props = {
  routes: Route[]; types: Record<string, string>; airport: string; airportPlaces: Place[]; standardCapacity: number; groupQuoteMessage: string; submissionKey: string; today: string;
  sourceTour: { slug: string; title: string } | null; initialPassengers: number;
  selectedRoute: Route | null; terms: { inclusions: string; exclusions: string } | null;
  submittedRequest: { reference: string; route: string; date: string; estimatedPrice: number | null; outstanding: string[] } | null;
  photoCredits: { name: string; source: string; license: string; licenseUrl: string }[];
};
const input = "min-w-0 w-full min-h-11 rounded-[1.4rem] border border-slate-300 bg-white px-4 py-2.5 text-base font-normal text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ocean)]";
const fixedLocation = "flex min-h-11 items-center gap-2.5 rounded-2xl bg-slate-100/80 px-4 py-2.5 text-sm font-semibold text-[var(--ocean)]";
const airportModes = [["arrival", "Arrival"], ["departure", "Departure"], ["round-trip", "Round Trip"]] as const;
const otherDestination = "__other__";
const primary = "inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[var(--ocean)] px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-125 disabled:opacity-60";
const section = "mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8";
const money = (amount: number) => `USD ${amount.toLocaleString("en-US", { maximumFractionDigits: 2 })}`;

export default function Transport({ routes, types, airport, airportPlaces, standardCapacity, groupQuoteMessage, selectedRoute, sourceTour, initialPassengers, submissionKey, today, terms, submittedRequest, photoCredits }: Props) {
  const site = useSiteConfig();
  const [step, setStep] = useState(0);
  const [search, setSearch] = useState("");
  const [result, setResult] = useState<{ key: string; quote: Quote | null } | null>(null);
  const calculator = useRef<HTMLElement>(null);
  const stepHeading = useRef<HTMLParagraphElement>(null);
  const form = useForm({
    submission_key: submissionKey, transfer_type: selectedRoute?.type ?? "arrival", custom_location: false,
    pickup_location: selectedRoute?.pickup ?? airport, destination: selectedRoute?.destination ?? "",
    travel_date: "", pickup_time: "", return_date: "", return_time: "", hotel_name: "",
    flight_number: "", return_flight_number: "", passengers: initialPassengers, luggage: 0, child_seats: 0,
    notes: "", full_name: "", phone: "", email: "", consent: false, website: "",
  });
  const { data, setData, errors } = form;
  const arrivals = routes.filter(({ type }) => type === "arrival");
  const distinct = <T,>(items: T[]) => [...new Set(items)];
  const layovers = routes.filter(({ type }) => type === "layover");
  const arrivalPlaces = airportPlaces.filter((place) => arrivals.some((route) => route.destination === place.name));
  const allPlaces = distinct(routes.flatMap((route) => [route.pickup, route.destination])).sort();
  const fromAirport = ["arrival", "layover"].includes(data.transfer_type);
  const toAirport = data.transfer_type === "departure";
  const roundTrip = data.transfer_type === "round-trip";
  const flight = fromAirport || toAirport || (roundTrip && [data.pickup_location, data.destination].some((name) => name === airport || /^(airport|znz)$/i.test(name.trim())));
  const airportMode = airportModes.some(([mode]) => mode === data.transfer_type);
  const isGroup = data.passengers > standardCapacity;
  const selectingArea = airportMode && !roundTrip;
  const selectedArea = data.custom_location ? otherDestination : toAirport ? data.pickup_location : data.destination;
  const ready = Boolean(data.pickup_location.trim() && data.destination.trim());
  const query = ready && !isGroup ? new URLSearchParams({
    transfer_type: data.transfer_type, pickup_location: data.pickup_location, destination: data.destination,
    passengers: String(data.passengers), luggage: String(data.luggage), child_seats: String(data.child_seats),
    pickup_time: data.pickup_time, return_time: roundTrip ? data.return_time : "",
    has_special_requests: data.notes.trim() ? "1" : "0", custom_location: data.custom_location ? "1" : "0",
  }).toString() : "";

  useEffect(() => {
    if (!query) return;
    const abort = new AbortController();
    const timer = window.setTimeout(async () => {
      try {
        const response = await fetch(`/transfers/estimate?${query}`, { signal: abort.signal, headers: { Accept: "application/json" } });
        if (!response.ok) throw new Error("Price unavailable");
        setResult({ key: query, quote: await response.json() as Quote });
      } catch {
        if (!abort.signal.aborted) setResult({ key: query, quote: null });
      }
    }, 140);
    return () => { window.clearTimeout(timer); abort.abort(); };
  }, [query]);

  const quote = query && result?.key === query ? result.quote : null;
  const subtotal = quote?.subtotal_minor == null ? null : quote.subtotal_minor / 100;
  const pending = Boolean(query && result?.key !== query);
  const reachCalculator = () => {
    calculator.current?.scrollIntoView({ block: "start" });
    calculator.current?.focus({ preventScroll: true });
  };
  function selectRoute(route: Route) {
    setStep(0);
    setData({ ...data, transfer_type: route.type, pickup_location: route.pickup, destination: route.destination, custom_location: false });
    reachCalculator();
  }
  function changeType(type: string) {
    if (data.transfer_type === type) return;
    const arrival = ["arrival", "layover"].includes(type);
    const knownArea = data.transfer_type === "departure" ? data.pickup_location : data.destination;
    const area = airportPlaces.some(({ name }) => name === knownArea) ? knownArea : "";
    setData({
      ...data, transfer_type: type, custom_location: false, pickup_location: arrival ? airport : type === "departure" ? area : type === "round-trip" && data.pickup_location !== airport ? data.pickup_location : "",
      destination: type === "layover" ? layovers[0]?.destination ?? "" : type === "departure" ? airport : arrival ? area : type === "round-trip" && data.destination !== airport ? data.destination : "",
      flight_number: "", return_flight_number: "", return_date: "", return_time: "",
    });
  }
  function chooseArea(area: string) {
    const key = toAirport ? "pickup_location" : "destination";
    setData({ ...data, [key]: area === otherDestination ? "" : area, custom_location: area === otherDestination });
  }

  function goToStep(next: number) {
    setStep(next);
    requestAnimationFrame(() => stepHeading.current?.focus());
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (step < 2) {
      goToStep(step + 1);
      return;
    }
    form.transform((fields) => ({ ...fields, submission_key: submissionKey }));
    form.post("/transfers", {
      preserveScroll: "errors",
      onSuccess: () => { setStep(0); form.reset(); },
      onError: (errors) => {
        const fields = Object.keys(errors);
        if (fields.some((name) => ["pickup_location", "destination", "passengers", "transfer_type"].includes(name))) goToStep(0);
        else if (fields.some((name) => /date|time|flight|hotel|luggage/.test(name))) goToStep(1);
      },
    });
  }

  const whatsappMessage = [
    "Hello Coast Rider, I’d like to request a transfer.",
    `Route: ${data.pickup_location || "To be arranged"} → ${data.destination || "To be arranged"}`,
    `Transfer: ${types[data.transfer_type]}`,
    `Travel date and time: ${[data.travel_date, data.pickup_time].filter(Boolean).join(" at ") || "To be arranged"}`,
    roundTrip && `Return date and time: ${[data.return_date, data.return_time].filter(Boolean).join(" at ") || "To be arranged"}`,
    flight && `Flight: ${data.flight_number || "To be shared"}`,
    roundTrip && data.return_flight_number && `Return flight: ${data.return_flight_number}`,
    `Hotel: ${data.hotel_name || "To be shared"}`,
    `Passengers: ${data.passengers}`, `Luggage: ${data.luggage}`, `Child seats: ${data.child_seats}`,
    `Estimated price: ${subtotal == null ? "Quote required" : `${money(subtotal)}${roundTrip ? " round-trip total" : ""}${quote?.outstanding.length ? " subtotal" : ""}`}`,
    `Special requests: ${data.notes || "None"}`,
  ].filter(Boolean).join("\n");

  return <>
    <Head title="Private Transfers Across Zanzibar | Coast Rider Tours">
      <meta name="description" content="Compare Zanzibar airport transfer rates and request a private ride to your hotel, ferry terminal or next destination." />
    </Head>
    <Navbar />
    <main>
      <section className="relative isolate overflow-hidden bg-[var(--ocean)] text-white">
        <img src="/images/experiences/transport-minivan.jpg" alt="" fetchPriority="high" className="absolute inset-0 -z-20 size-full object-cover object-center" />
        <div className="absolute inset-0 -z-10 bg-gradient-to-br from-[#061d39]/90 via-[#082b50]/55 to-[#082b50]/30" />
        <div className={`${section} grid items-start gap-7 lg:grid-cols-[.9fr_1.1fr] lg:gap-12`}>
          <div className="lg:sticky lg:top-28 lg:self-start lg:py-16">
            <h1 className="max-w-xl font-display text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">Private Transfers Across Zanzibar</h1>
            <p className="mt-4 max-w-lg text-base leading-relaxed text-slate-100 sm:text-lg">Comfortable and convenient airport and hotel transportation, with clear pricing for your entire group.</p>
            <ul className="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold">
              {["Private vehicle", "Local drivers", "Clear USD pricing"].map((value) => <li key={value} className="inline-flex items-center gap-2"><Check size={16} className="text-orange-300" aria-hidden="true" />{value}</li>)}
            </ul>
          </div>
          <section ref={calculator} id="calculator" tabIndex={-1} className="min-w-0 scroll-mt-24 rounded-[1.75rem] border border-white/80 bg-white p-5 text-slate-900 shadow-xl sm:p-7">
            {submittedRequest && <div role="status" className="mb-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900">
              <p className="font-bold">Request received · {submittedRequest.reference}</p>
              <p className="mt-1">{submittedRequest.route} · {submittedRequest.date}</p>
              <p>Our team will confirm availability and the final price.</p>
            </div>}
            <h2 className="font-display text-2xl font-bold text-[var(--ocean)]">Find Your Private Transfer</h2>
            {sourceTour && <div className="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
              <p className="font-semibold text-[var(--ocean)]">Transfer for your Zanzibar trip</p>
              <p className="mt-1">Planning {sourceTour.title}? Choose your transfer route using the passenger count from your tour.</p>
            </div>}
            <p ref={stepHeading} tabIndex={-1} className="mt-2 scroll-mt-28 text-sm font-semibold text-slate-600">
              Step {step + 1} of 3 · {["Route and passengers", "Travel details", "Contact details"][step]}
            </p>
            <form onSubmit={submit} className="mt-4 grid gap-3.5 sm:gap-4">
              {step === 0 && <>
              <div role="group" aria-label="Airport transfer type" className="grid grid-cols-3 gap-1 rounded-full bg-slate-100 p-1">
                {airportModes.map(([mode, label]) => <button key={mode} type="button" aria-pressed={data.transfer_type === mode}
                  className={`min-h-11 rounded-full px-1 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ocean)] ${data.transfer_type === mode ? "bg-[var(--ocean)] text-white shadow-sm" : "text-slate-700 hover:bg-white"}`}
                  onClick={() => changeType(mode)}>{label}</button>)}
              </div>
              {!airportMode && <Field label="Other transfer services" error={errors.transfer_type}>
                <select className={input} value={data.transfer_type} onChange={(e) => changeType(e.target.value)}>
                  {Object.entries(types).filter(([key]) => !airportModes.some(([mode]) => mode === key) && (key !== "layover" || layovers.length > 0))
                    .map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                </select>
              </Field>}
              <div className="grid gap-3 sm:grid-cols-2">
                {fromAirport ? <Field label="Pickup location"><span className={fixedLocation}><Plane size={16} className="shrink-0 text-[var(--ocean)]" aria-hidden="true" />{airport}</span></Field>
                  : selectingArea ? <DestinationPicker label="Select Your Pickup Area" value={selectedArea} choices={airportPlaces} onChange={chooseArea} error={errors.pickup_location} />
                  : <Location label="Pickup location" value={data.pickup_location} choices={allPlaces} onChange={(value) => setData("pickup_location", value)} error={errors.pickup_location} />}
                {toAirport ? <Field label="Drop-off location"><span className={fixedLocation}><Plane size={16} className="shrink-0 text-[var(--ocean)]" aria-hidden="true" />{airport}</span></Field>
                  : selectingArea ? <DestinationPicker label="Select Your Destination" value={selectedArea} choices={arrivalPlaces} onChange={chooseArea} error={errors.destination} />
                  : <Location label={data.transfer_type === "layover" ? "Experience" : "Destination"} value={data.destination} choices={data.transfer_type === "layover" ? layovers.map((route) => route.destination) : allPlaces} onChange={(value) => setData("destination", value)} error={errors.destination} />}
                {selectingArea && data.custom_location && <div className="sm:col-span-2"><Field label={toAirport ? "Tell us your pickup area" : "Tell us your destination"} error={toAirport ? errors.pickup_location : errors.destination}>
                  <input className={input} required maxLength={190} value={toAirport ? data.pickup_location : data.destination} onChange={(e) => setData(toAirport ? "pickup_location" : "destination", e.target.value)} />
                </Field></div>}
              </div>
              <GuestCountField label="Passengers" description="Including children and infants" layout="inline" min={1} max={100} live
                value={data.passengers} onChange={(value) => setData({ ...data, passengers: value, child_seats: Math.min(data.child_seats, value) })} error={errors.passengers} />
              </>}
              {step === 1 && <>
              <Field label="Hotel or accommodation" error={errors.hotel_name}>
                  <input className={input} maxLength={190} placeholder="Name of your hotel or lodge" value={data.hotel_name} onChange={(e) => setData("hotel_name", e.target.value)} />
              </Field>
              <div className={`grid grid-cols-2 gap-3 ${flight ? "sm:grid-cols-3" : ""}`}>
                <Field label={roundTrip ? "Arrival date" : "Travel date"} error={errors.travel_date}><input className={input} type="date" min={today} required value={data.travel_date} onChange={(e) => setData("travel_date", e.target.value)} /></Field>
                {flight && <Field label="Flight number" error={errors.flight_number}><input className={input} placeholder="e.g. QR1487" maxLength={60} value={data.flight_number} onChange={(e) => setData("flight_number", e.target.value)} /></Field>}
                <div className={flight ? "col-span-2 sm:col-span-1" : ""}><Field label="Pickup or flight time" error={errors.pickup_time}><input className={input} type="time" required value={data.pickup_time} onChange={(e) => setData("pickup_time", e.target.value)} /></Field></div>
              </div>
              {roundTrip && <div className="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-3">
                <Field label="Return date" error={errors.return_date}><input className={input} type="date" min={data.travel_date || today} required value={data.return_date} onChange={(e) => setData("return_date", e.target.value)} /></Field>
                <Field label="Return pickup time" error={errors.return_time}><input className={input} type="time" required value={data.return_time} onChange={(e) => setData("return_time", e.target.value)} /></Field>
                {flight && <div className="col-span-2 sm:col-span-1"><Field label="Return flight number" error={errors.return_flight_number}><input className={input} placeholder="Optional" maxLength={60} value={data.return_flight_number} onChange={(e) => setData("return_flight_number", e.target.value)} /></Field></div>}
              </div>}
              <Field label="Luggage pieces" error={errors.luggage}><input type="number" min={0} max={100} required className={input} value={data.luggage} onChange={(e) => setData("luggage", Number(e.target.value))} /></Field>
              </>}

              <div aria-live="polite" className="mt-1 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div className="flex items-center gap-3.5 px-4 py-3.5 sm:px-5">
                  <div className="grid h-16 w-20 shrink-0 place-items-center rounded-2xl bg-orange-50 text-[var(--ocean)] sm:w-24">
                    <Van size={37} strokeWidth={1.5} aria-hidden="true" />
                  </div>
                  <div className="min-w-0">
                    <h3 className="font-display font-bold text-[var(--ocean)]">Private Transfer</h3>
                    <p className="mt-1 flex items-center gap-1.5 text-xs text-slate-600">
                      <Users size={14} aria-hidden="true" className="shrink-0" />{data.passengers} {data.passengers === 1 ? "passenger" : "passengers"} · {roundTrip ? "Round trip" : data.transfer_type === "layover" ? "Layover experience" : "One way"}
                    </p>
                    {ready && <p className="mt-1 break-words text-sm font-medium text-slate-700">{fromAirport ? "ZNZ Airport" : data.pickup_location} → {toAirport ? "ZNZ Airport" : data.destination}{data.transfer_type === "layover" ? " → Airport" : ""}</p>}
                  </div>
                </div>

                <div className="border-t border-orange-100 bg-orange-50/60 px-4 py-3.5 sm:px-5">
                  {subtotal != null && <p className="text-xs font-semibold text-slate-700">{quote?.pricing_mode === "ESTIMATED_SUBTOTAL" ? "Estimated subtotal" : "Estimated transfer price"}</p>}
                  {ready && !isGroup && !pending && subtotal == null && <p className="text-xs font-medium text-slate-700">On Request</p>}
                  <p className={`mt-1 font-display font-extrabold leading-tight text-[var(--ocean)] ${subtotal == null ? "text-base" : "text-[1.75rem]"}`}>
                    {isGroup ? "Request a Custom Quote" : pending ? "Checking rate…" : subtotal != null ? <>{money(subtotal)} <span className="font-sans text-sm font-medium text-slate-700">{roundTrip ? "total · round trip" : data.transfer_type === "layover" ? "/ vehicle" : "total"}</span></> : ready ? "Request a Custom Quote" : "Choose your route to see its price"}
                  </p>
                  {isGroup ? <p className="mt-1 text-xs font-semibold text-slate-700">{groupQuoteMessage}</p> : <>
                    {subtotal != null && data.transfer_type !== "layover" && <p className="mt-1 text-xs text-slate-700">{`${money((quote?.lines.reduce((sum, line) => sum + line.base_minor, 0) ?? 0) / 100)} per passenger × ${data.passengers}`}</p>}
                    {roundTrip && quote?.lines.map((line) => <p key={line.route_id} className="mt-1 text-xs text-slate-700">{line.route} · {money(line.total_minor / 100)}</p>)}
                    {quote?.outstanding.map((item) => <p key={item} className="mt-1 text-xs text-slate-700">{item} to be confirmed.</p>)}
                  </>}
                </div>
              </div>

              {step === 2 && <div className="grid gap-3 sm:grid-cols-2">
                <Field label="Child seats requested" error={errors.child_seats}><input type="number" min={0} max={Math.min(20, data.passengers)} required className={input} value={data.child_seats} onChange={(e) => setData("child_seats", Number(e.target.value))} /></Field>
                <div className="sm:col-span-2"><Field label="Special requirements (optional)" error={errors.notes}><textarea className={input} rows={2} maxLength={2000} value={data.notes} onChange={(e) => setData("notes", e.target.value)} /></Field></div>
                <Field label="Full name" error={errors.full_name}><input className={input} autoComplete="name" maxLength={120} required value={data.full_name} onChange={(e) => setData("full_name", e.target.value)} /></Field>
                <Field label="Phone / WhatsApp" error={errors.phone}><input className={input} autoComplete="tel" type="tel" placeholder="+255 …" required value={data.phone} onChange={(e) => setData("phone", e.target.value)} /></Field>
                <Field label="Email (optional)" error={errors.email}><input className={input} autoComplete="email" type="email" maxLength={190} value={data.email} onChange={(e) => setData("email", e.target.value)} /></Field>
                <label className="flex items-start gap-2 text-sm sm:col-span-2"><input className="mt-1" type="checkbox" required checked={data.consent} onChange={(e) => setData("consent", e.target.checked)} /> I agree to be contacted about this transfer.</label>
                {errors.consent && <p role="alert" className="text-sm text-rose-700 sm:col-span-2">{errors.consent}</p>}
              </div>}

              <button type="submit" disabled={form.processing || !ready} className={`${primary} min-h-12 !rounded-full`}>
                {form.processing ? "Sending…" : step === 2 ? "Send Transfer Request" : "Next"}<ArrowRight size={16} aria-hidden="true" />
              </button>
              {step > 0 && <button type="button" className="justify-self-center text-sm font-semibold text-[var(--ocean)] underline" onClick={() => goToStep(step - 1)}>Back</button>}
              {site.whatsappNumber && ready && <a href={pending ? undefined : getWhatsAppLink(whatsappMessage, site)} aria-disabled={pending || undefined} target="_blank" rel="noopener noreferrer" className="justify-self-center text-sm font-bold text-emerald-800 underline underline-offset-2"><MessageCircle size={15} className="mr-1 inline" aria-hidden="true" />Ask on WhatsApp</a>}
            </form>
            {step === 0 && airportMode && <div className="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 border-t border-slate-200 pt-3 text-xs font-semibold text-[var(--ocean)]" aria-label="Other transfer services">
              {(["hotel", "ferry", "custom"] as const).map((mode) => <button key={mode} type="button" className="py-1 underline underline-offset-2" onClick={() => changeType(mode)}>{types[mode]}</button>)}
            </div>}
          </section>
        </div>
      </section>

      <section className={section}>
        <h2 className="font-display text-3xl font-bold text-[var(--ocean)]">Popular Airport Transfers</h2>
        <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {arrivals.filter(({ featured, price }) => featured && price !== null).map((route) => <article key={route.id} className="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
            {route.image && <img src={route.image} alt={route.destination} className="aspect-[16/9] w-full object-cover" loading="lazy" decoding="async" />}
            <div className="flex flex-1 flex-col gap-1 p-4">
              <h3 className="font-display text-lg font-bold text-[var(--ocean)]">ZNZ Airport → {route.destination}</h3>
              <p className="text-sm text-slate-600">Up to {route.capacity} passengers · Private vehicle</p>
              <p className="mb-3 text-lg font-bold">{route.price === null ? "On Request" : `${money(route.price)} / passenger`}</p>
              <button type="button" onClick={() => selectRoute(route)} className={`${primary} mt-auto self-start`} aria-label={`Request transfer to ${route.destination}`}>Request Transfer</button>
            </div>
          </article>)}
        </div>
      </section>

      <section className="border-y border-slate-200 bg-slate-50">
        <div className={section}>
          <h2 className="font-display text-3xl font-bold text-[var(--ocean)]">Zanzibar Airport Transfer Rates</h2>
          <label className="mt-4 grid max-w-sm gap-1.5 text-sm font-semibold">Search destinations<input type="search" className={input} value={search} onChange={(event) => setSearch(event.target.value)} /></label>
          <div className="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <table className="w-full table-fixed text-left text-sm">
              <thead className="bg-[var(--ocean)] text-white"><tr><th scope="col" className="px-2 py-3 sm:px-4">Destination</th><th scope="col" className="px-2 py-3 sm:px-4">Max. standard</th><th scope="col" className="px-2 py-3 sm:px-4">USD / passenger</th><th scope="col" className="px-2 py-3 sm:px-4">Request</th></tr></thead>
              <tbody>
                {arrivals.filter((route) => route.destination.toLowerCase().includes(search.trim().toLowerCase())).sort((a, b) => a.destination.localeCompare(b.destination)).map((route) => <tr key={route.id} className="border-b border-slate-100 last:border-0">
                  <th scope="row" className="break-words px-2 py-3 font-semibold sm:px-4">{route.destination}</th>
                  <td className="px-2 py-3 sm:px-4">1–{Math.min(route.capacity, standardCapacity)}</td>
                  <td className="px-2 py-3 font-semibold sm:px-4">{route.price == null ? "On Request" : route.price.toLocaleString("en-US")}</td>
                  <td className="px-2 py-3 sm:px-4"><button type="button" onClick={() => selectRoute(route)} className="min-h-10 text-left font-bold text-[var(--ocean)] underline underline-offset-2" aria-label={`Request transfer to ${route.destination}`}>{route.price == null ? "Quote" : "Request"}</button></td>
                </tr>)}
                {!arrivals.some((route) => route.destination.toLowerCase().includes(search.trim().toLowerCase())) && <tr><td colSpan={4} className="p-4">No destinations found.</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      </section>

      {!!layovers.length && <section className={`${section} grid gap-4 md:grid-cols-2`} aria-label="Layover experiences">
        {layovers.map((route) => <article key={route.id} className="rounded-2xl border border-slate-200 p-5 sm:p-6">
          <h2 className="font-display text-2xl font-bold text-[var(--ocean)]">{route.destination}</h2>
          <p className="mt-2 font-bold">{route.price === null ? "On Request" : `${money(route.price)} / vehicle`}</p><p className="mt-1 text-sm text-slate-600">Up to {route.capacity} passengers · Private vehicle</p>
          {route.itinerary && <ol className="mt-3 list-decimal space-y-1 pl-5 text-sm text-slate-700">{route.itinerary.split("\n").filter(Boolean).map((stop) => <li key={stop}>{stop}</li>)}</ol>}
          {route.description && <p className="mt-4 text-sm text-slate-600">{route.description}</p>}
          <button type="button" onClick={() => selectRoute(route)} className={`${primary} mt-4`}>Request Layover Experience</button>
        </article>)}
      </section>}

      <section className={section}>
        <h2 className="font-display text-3xl font-bold text-[var(--ocean)]">How It Works</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-3">
          {[[MapPin, "Choose Your Route", "Pick your pickup and destination."], [Tags, "View Your Price", "See the estimated total for your group."], [CarFront, "Confirm Your Transfer", "Send a request. Our team confirms the vehicle and final details."]].map(([Icon, label, description]) => {
            const StepIcon = Icon as typeof MapPin;
            return <div key={label as string} className="rounded-2xl border border-slate-200 p-5"><StepIcon className="text-[var(--accent)]" aria-hidden="true" /><h3 className="mt-3 font-bold">{label as string}</h3><p className="mt-1 text-sm text-slate-600">{description as string}</p></div>;
          })}
        </div>
        {terms && <div className="mt-8 grid gap-5 sm:grid-cols-2">
          {[["Included", terms.inclusions], ["Excluded", terms.exclusions]].map(([label, content]) => <div key={label}>
            <h3 className="font-bold text-[var(--ocean)]">{label}</h3>
            <ul className="mt-2 list-disc space-y-1 pl-5 text-sm">{content.split("\n").filter(Boolean).map((line) => <li key={line}>{line}</li>)}</ul>
          </div>)}
        </div>}
        <details className="mt-6 text-xs text-slate-600"><summary className="cursor-pointer underline">Photo credits</summary><ul className="mt-2 space-y-1">{photoCredits.map(({ name, source, license, licenseUrl }) => <li key={source}><a href={source} className="underline">{name}</a> · <a href={licenseUrl} className="underline">{license}</a> · resized for the web</li>)}</ul></details>
      </section>
    </main>
    <Footer />
  </>;
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return <label className="grid min-w-0 gap-1.5 self-start text-sm font-semibold text-slate-700">{label}{children}{error && <span role="alert" className="font-normal text-rose-700">{error}</span>}</label>;
}

function Location({ label, value, choices, onChange, error }: { label: string; value: string; choices: string[]; onChange: (value: string) => void; error?: string }) {
  const id = useId();
  const [open, setOpen] = useState(false);
  const [selected, setSelected] = useState(-1);
  const matches = choices.filter((choice) => choice.toLowerCase().includes(value.trim().toLowerCase())).slice(0, 7);
  const visible = open && matches.length > 0;
  function choose(name: string) { onChange(name); setOpen(false); setSelected(-1); }

  return <div className="relative grid min-w-0 gap-1.5 self-start">
    <label htmlFor={id} className="text-sm font-semibold text-slate-700">{label}</label>
    <input id={id} className={input} role="combobox" aria-autocomplete="list" aria-expanded={visible} aria-controls={visible ? `${id}-choices` : undefined}
      aria-activedescendant={visible && matches[selected] ? `${id}-option-${selected}` : undefined} aria-describedby={error ? `${id}-error` : undefined}
      autoComplete="off" required maxLength={190} placeholder="Search a location" value={value}
      onFocus={() => setOpen(true)} onBlur={() => setOpen(false)} onChange={(event) => { onChange(event.target.value); setSelected(-1); setOpen(true); }}
      onKeyDown={(event) => {
        if (event.key === "Escape") { setOpen(false); return; }
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
          event.preventDefault();
          setOpen(true);
          setSelected((index) => event.key === "ArrowDown" ? Math.min(matches.length - 1, index + 1) : Math.max(0, index - 1));
        }
        if (event.key === "Enter" && visible && matches[selected]) { event.preventDefault(); choose(matches[selected]); }
      }} />
    {visible && <ul role="listbox" id={`${id}-choices`} className="absolute inset-x-0 top-full z-20 max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
      {matches.map((name, index) => <li role="option" id={`${id}-option-${index}`} aria-selected={index === selected} key={name}
        className={`cursor-pointer rounded-lg px-3 py-2.5 text-sm ${index === selected ? "bg-sky-50" : "hover:bg-slate-50"}`}
        onMouseDown={(event) => event.preventDefault()} onClick={() => choose(name)}>{name}</li>)}
    </ul>}
    {error && <p role="alert" id={`${id}-error`} className="text-sm text-rose-700">{error}</p>}
  </div>;
}

function DestinationPicker({ label, value, choices, onChange, error }: {
  label: string; value: string; choices: Place[]; onChange: (value: string) => void; error?: string;
}) {
  const id = useId();
  const trigger = useRef<HTMLButtonElement>(null);
  const searchInput = useRef<HTMLInputElement>(null);
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState("");
  const [active, setActive] = useState(-1);
  const normalize = (text: string) => text.normalize("NFD").replace(/\p{Mark}|[^\p{Letter}\p{Number}]/gu, "").toLowerCase();
  const key = normalize(search);
  const results = choices.filter(({ name, aliases }) => [name, ...aliases].some((term) => normalize(term).includes(key)));
  const options = [...results, { name: "Other Destination", aliases: [] }];
  const displayValue = value === otherDestination ? "Other Destination" : value;

  function openPicker() {
    setSearch("");
    setActive(-1);
    setOpen(true);
    requestAnimationFrame(() => searchInput.current?.focus());
  }

  function closePicker() {
    setOpen(false);
    trigger.current?.focus();
  }

  function choose(index: number) {
    onChange(index === results.length ? otherDestination : results[index].name);
    closePicker();
  }

  return <div className="relative min-w-0" onBlur={(event) => {
    if (!event.currentTarget.contains(event.relatedTarget as Node | null)) setOpen(false);
  }}>
    <span id={`${id}-label`} className="mb-1.5 block text-sm font-semibold text-slate-700">{label}</span>
    <button ref={trigger} type="button" aria-label={displayValue ? `${label}: ${displayValue}` : label}
      aria-haspopup="listbox" aria-expanded={open} aria-controls={open ? `${id}-options` : undefined}
      aria-describedby={error ? `${id}-error` : undefined}
      onClick={() => open ? setOpen(false) : openPicker()}
      onKeyDown={(event) => { if (event.key === "ArrowDown") { event.preventDefault(); openPicker(); } }}
      className={`${input} flex min-h-11 items-center justify-between gap-2 text-left ${displayValue ? "" : "text-slate-600"}`}>
      <span>{displayValue || "Choose an area"}</span><ChevronDown size={17} className="shrink-0 text-[var(--ocean)]" aria-hidden="true" />
    </button>
    {open && <div className="absolute inset-x-0 top-full z-30 mt-1 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
      <input ref={searchInput} role="combobox" type="search" aria-label="Search areas" aria-autocomplete="list" aria-expanded="true"
        aria-controls={`${id}-options`} aria-activedescendant={active >= 0 ? `${id}-option-${active}` : undefined}
        autoComplete="off" placeholder="Search areas" className={input} value={search}
        onChange={(event) => { setSearch(event.target.value); setActive(-1); }}
        onKeyDown={(event) => {
          if (event.key === "Escape") { event.preventDefault(); closePicker(); }
          if (event.key === "Enter") { event.preventDefault(); choose(Math.max(0, active)); }
          if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            const next = Math.max(0, Math.min(options.length - 1, active + (event.key === "ArrowDown" ? 1 : -1)));
            setActive(next);
            document.getElementById(`${id}-option-${next}`)?.scrollIntoView({ block: "nearest" });
          }
        }} />
      <ul role="listbox" id={`${id}-options`} aria-labelledby={`${id}-label`} className="mt-1 max-h-60 overflow-y-auto overscroll-contain">
        {options.map(({ name }, index) => <li key={index === results.length ? otherDestination : name}
          role="option" id={`${id}-option-${index}`} aria-selected={index === active}
          className={`cursor-pointer rounded-lg px-3 py-2.5 text-sm ${index === active ? "bg-sky-100" : "hover:bg-slate-100"}`}
          onMouseDown={(event) => event.preventDefault()} onClick={() => choose(index)}>{name}</li>)}
      </ul>
    </div>}
    {error && <p id={`${id}-error`} role="alert" className="mt-1 text-sm text-rose-700">{error}</p>}
  </div>;
}
