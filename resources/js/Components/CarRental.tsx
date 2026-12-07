import { useEffect, useRef, type FormEvent, type ReactNode } from "react";
import { useForm } from "@inertiajs/react";
import { ArrowRight, Check, Users, Wifi } from "lucide-react";

export type RentalVehicle = {
  id: number;
  name: string;
  passengers: number;
  image: string;
  isIllustration: boolean;
  currency: string;
  selfDriveRate: number | null;
  withDriverRate: number | null;
};

export type SubmittedRental = {
  reference: string;
  vehicle: string;
  mode: string;
  days: number;
  price: number | null;
  currency: string;
} | null;

const modes = [
  { value: "self-drive", label: "Self-drive", rate: "selfDriveRate" },
  { value: "with-driver", label: "With driver", rate: "withDriverRate" },
] as const;

function money(amount: number, currency: string) {
  return new Intl.NumberFormat("en-US", { style: "currency", currency }).format(amount);
}

function rateLabel(rate: number | null, currency: string) {
  return rate === null ? "On request" : `${money(rate, currency)} / day`;
}

const input = "w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus-visible:outline-2 focus-visible:outline-[var(--ocean)]";

export function CarRental({ vehicles, submitted }: { vehicles: RentalVehicle[]; submitted: SubmittedRental }) {
  const details = useRef<HTMLHeadingElement>(null);
  const receipt = useRef<HTMLDivElement>(null);
  const form = useForm({
    vehicle_id: 0,
    trip_type: "",
    pickup_location: "",
    destination: "",
    travel_date: "",
    pickup_time: "",
    return_date: "",
    return_time: "",
    passengers: 1,
    luggage: 0,
    full_name: "",
    phone: "",
    email: "",
    notes: "",
    consent: false,
    website: "",
  });
  const vehicle = vehicles.find((item) => item.id === form.data.vehicle_id);
  const mode = modes.find((item) => item.value === form.data.trip_type);
  const { travel_date, pickup_time, return_date, return_time } = form.data;
  const elapsed = Date.parse(`${return_date}T${return_time}+03:00`) - Date.parse(`${travel_date}T${pickup_time}+03:00`);
  const days = elapsed > 0 ? Math.ceil(elapsed / 86_400_000) : null;
  const invalidEnd = Number.isFinite(elapsed) && elapsed <= 0;
  const rate = vehicle && mode ? vehicle[mode.rate] : null;
  const today = new Intl.DateTimeFormat("sv-SE", { timeZone: "Africa/Dar_es_Salaam" }).format(new Date());

  useEffect(() => {
    if (submitted) receipt.current?.focus();
  }, [submitted]);

  function select(vehicle: RentalVehicle) {
    form.clearErrors("vehicle_id", "passengers");
    form.setData((current) => ({
      ...current,
      vehicle_id: vehicle.id,
      passengers: Math.min(current.passengers, vehicle.passengers),
    }));
    requestAnimationFrame(() => details.current?.focus());
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    form.post("/transfers/rentals", {
      errorBag: "rental",
      preserveScroll: true,
      onSuccess: () => form.reset(),
    });
  }

  return (
    <section id="car-hire" className="scroll-mt-24 bg-slate-50 py-12 sm:py-16">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
          <div>
            <h2 className="font-display text-3xl font-extrabold text-[var(--ocean)] sm:text-4xl">Car hire in Zanzibar</h2>
            <p className="mt-2 text-slate-600">Choose your vehicle and hire it with a driver or drive it yourself.</p>
          </div>
          <span className="inline-flex items-center gap-2 rounded-full bg-sky-100 px-4 py-2 text-sm font-bold text-[var(--ocean)]">
            <Wifi className="size-4" aria-hidden="true" /> Free Wi-Fi in every vehicle
          </span>
        </div>

        {submitted && (
          <div ref={receipt} tabIndex={-1} role="status" className="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-950">
            <strong className="flex items-center gap-2"><Check className="size-4" /> Request received · {submitted.reference}</strong>
            <p className="mt-1 text-sm">{submitted.vehicle} · {submitted.mode} · {submitted.days} day(s){submitted.price === null ? "" : ` · Estimated total ${money(submitted.price, submitted.currency)}`}</p>
            <p className="mt-1 text-sm">Our team will confirm availability and the final price.</p>
          </div>
        )}

        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {vehicles.map((item) => (
            <article key={item.id} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
              <img src={item.image} alt={item.isIllustration ? `Example ${item.name}` : item.name} loading="lazy" className="aspect-[16/10] w-full object-cover" />
              <div className="p-4">
                <h3 className="text-lg font-bold text-[var(--ocean)]">{item.name}</h3>
                <div className="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-slate-600">
                  <span className="inline-flex items-center gap-1"><Users className="size-4" /> Up to {item.passengers}</span>
                  <span className="inline-flex items-center gap-1"><Wifi className="size-4" /> Free Wi-Fi</span>
                </div>
                {item.isIllustration && <p className="mt-1 text-xs text-slate-600">Vehicle category shown</p>}
                <dl className="my-4 grid gap-2 border-y border-slate-100 py-3 text-sm">
                  {modes.map((option) => (
                    <div key={option.value} className="flex flex-wrap justify-between gap-x-2">
                      <dt className="text-slate-600">{option.label}</dt>
                      <dd className="font-bold text-[var(--ocean)]">{rateLabel(item[option.rate], item.currency)}</dd>
                    </div>
                  ))}
                </dl>
                <button type="button" onClick={() => select(item)} aria-label={`Select ${item.name}`} aria-pressed={vehicle?.id === item.id} className="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[var(--ocean)] px-3 py-2 text-sm font-bold text-white">
                  {vehicle?.id === item.id ? "Selected" : "Choose vehicle"} <ArrowRight className="size-4" />
                </button>
              </div>
            </article>
          ))}
        </div>

        {vehicle && (
          <form onSubmit={submit} className="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
            <h3 ref={details} tabIndex={-1} className="scroll-mt-28 text-xl font-extrabold text-[var(--ocean)]">Book {vehicle.name}</h3>
            <fieldset className="mt-4">
              <legend className="text-sm font-bold text-slate-800">How would you like to hire the vehicle?</legend>
              <div className="mt-2 grid gap-2 sm:grid-cols-2">
                {modes.map((option) => (
                  <label key={option.value} className="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 p-3 has-checked:border-sky-700 has-checked:bg-sky-50">
                    <input type="radio" name="rental_mode" required checked={form.data.trip_type === option.value} onChange={() => form.setData("trip_type", option.value)} />
                    <span><strong className="block text-sm text-[var(--ocean)]">{option.label}</strong><span className="text-sm text-slate-600">{rateLabel(vehicle[option.rate], vehicle.currency)}</span></span>
                  </label>
                ))}
              </div>
            </fieldset>

            <div className="mt-4 grid gap-4 sm:grid-cols-2">
              <Field label="Pickup location"><input required className={input} value={form.data.pickup_location} onChange={(e) => form.setData("pickup_location", e.target.value)} /></Field>
              <Field label="Drop-off location"><input required className={input} value={form.data.destination} onChange={(e) => form.setData("destination", e.target.value)} /></Field>
              <Field label="Pickup date"><input required type="date" min={today} className={input} value={travel_date} onInput={(e) => form.setData("travel_date", e.currentTarget.value)} /></Field>
              <Field label="Pickup time"><input required type="time" className={input} value={pickup_time} onInput={(e) => form.setData("pickup_time", e.currentTarget.value)} /></Field>
              <Field label="Return date"><input required type="date" min={travel_date || today} className={input} value={return_date} onInput={(e) => form.setData("return_date", e.currentTarget.value)} /></Field>
              <Field label="Return time"><input required type="time" className={input} value={return_time} onInput={(e) => form.setData("return_time", e.currentTarget.value)} /></Field>
              <Field label="Passengers"><input required type="number" min={1} max={vehicle.passengers} className={input} value={form.data.passengers} onChange={(e) => form.setData("passengers", e.target.valueAsNumber || 1)} /></Field>
              <Field label="Luggage"><input required type="number" min={0} max={100} className={input} value={form.data.luggage} onChange={(e) => form.setData("luggage", e.target.valueAsNumber || 0)} /></Field>
            </div>

            <div aria-live="polite" className="my-5 rounded-xl bg-slate-100 p-4 text-sm">
              {invalidEnd ? <strong>Return must be after pickup.</strong> : days && mode ? (
                <><strong className="text-[var(--ocean)]">{rate === null ? "Request a quote" : `Estimated total ${money(rate * days, vehicle.currency)}`}</strong>
                <p className="mt-1 text-slate-600">{days} rental day(s) · {mode.label} · Free Wi-Fi. Each started 24-hour period counts as one rental day.</p></>
              ) : <p className="text-slate-700">Choose a hire option and enter both dates and times to see your estimate.</p>}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Full name"><input required autoComplete="name" className={input} value={form.data.full_name} onChange={(e) => form.setData("full_name", e.target.value)} /></Field>
              <Field label="WhatsApp / phone"><input required type="tel" autoComplete="tel" className={input} value={form.data.phone} onChange={(e) => form.setData("phone", e.target.value)} /></Field>
              <Field label="Email (optional)"><input type="email" autoComplete="email" className={input} value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} /></Field>
              <Field label="Notes (optional)"><textarea rows={2} className={input} value={form.data.notes} onChange={(e) => form.setData("notes", e.target.value)} /></Field>
            </div>
            <input type="text" tabIndex={-1} autoComplete="off" className="hidden" value={form.data.website} onChange={(e) => form.setData("website", e.target.value)} />
            <label className="mt-4 flex items-start gap-2 text-sm text-slate-700">
              <input required type="checkbox" checked={form.data.consent} onChange={(e) => form.setData("consent", e.target.checked)} className="mt-1" />
              I agree that Coast Rider may use my details to arrange this rental.
            </label>
            {Object.keys(form.errors).length > 0 && <ul role="alert" className="mt-3 list-disc pl-5 text-sm text-red-700">{Object.values(form.errors).map((error, i) => <li key={i}>{error}</li>)}</ul>}
            <button disabled={form.processing || invalidEnd} className="mt-4 min-h-11 rounded-xl bg-[var(--ocean)] px-5 py-2.5 font-bold text-white disabled:opacity-50">
              {form.processing ? "Sending…" : "Request this vehicle"}
            </button>
          </form>
        )}
      </div>
    </section>
  );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
  return <label className="grid content-start gap-1.5 text-sm font-semibold text-slate-800"><span>{label}</span>{children}</label>;
}
