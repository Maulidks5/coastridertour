import { router, useForm } from "@inertiajs/react";
import { Plus } from "lucide-react";
import { useState, type FormEvent, type ReactNode } from "react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminPageHeader } from "@/Components/AdminUi";
import { AdminRentalVehicles, type RentalVehicle } from "@/Components/AdminRentalVehicles";
import { compressImageForUpload, showImageCompressionError } from "@/lib/compressImageForUpload";

type RouteFields = {
  route_type: string; pickup_location: string; destination: string; route_price: string; round_trip_passenger_price: string; pickup_aliases: string; destination_aliases: string;
  passenger_capacity: number; luggage_capacity: string; vehicle_category: string;
  child_seat_capacity: number; child_seat_fee: string; night_surcharge: string; night_start: string; night_end: string;
  is_verified: boolean; is_active: boolean; is_featured: boolean; sort_order: number; description: string; itinerary: string;
};
type Route = Omit<RouteFields, "route_price" | "round_trip_passenger_price" | "luggage_capacity" | "description" | "itinerary" | "pickup_aliases" | "destination_aliases"> & {
  id: number; route_price: string | null; round_trip_passenger_price: string | null; luggage_capacity: number | null; description: string | null;
  itinerary: string | null; image_path: string | null; pickup_aliases: string[] | null; destination_aliases: string[] | null;
};
type RouteFormData = RouteFields & { image: File | null };
type Props = {
  routes: Route[]; legacyRoutes: Pick<Route, "id" | "pickup_location" | "destination">[];
  rentalVehicles: RentalVehicle[]; types: Record<string, string>; vehicles: string[]; airport: string; standardCapacity: number;
  terms: { transfer_inclusions?: string; transfer_exclusions?: string; transfer_terms_verified?: string };
};

const input = "min-w-0 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base font-normal";
const button = "inline-flex min-h-11 items-center gap-2 rounded-xl bg-[var(--ocean)] px-4 py-2.5 text-sm font-bold text-white disabled:opacity-60";
const panel = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5";
const blank = (airport: string, standardCapacity: number): RouteFormData => ({
  route_type: "arrival", pickup_location: airport, destination: "", route_price: "", round_trip_passenger_price: "", passenger_capacity: standardCapacity, pickup_aliases: "", destination_aliases: "",
  luggage_capacity: "", vehicle_category: "private-vehicle", child_seat_capacity: 0, child_seat_fee: "0",
  night_surcharge: "0", night_start: "22:00", night_end: "06:00", is_verified: false, is_active: false,
  is_featured: false, sort_order: 50, description: "", itinerary: "", image: null,
});

export default function TransportRoutes({ routes, legacyRoutes, rentalVehicles, types, vehicles, airport, standardCapacity, terms }: Props) {
  const [adding, setAdding] = useState(false);
  const [search, setSearch] = useState("");
  const termForm = useForm({
    transfer_inclusions: terms.transfer_inclusions ?? "",
    transfer_exclusions: terms.transfer_exclusions ?? "",
    transfer_terms_verified: terms.transfer_terms_verified === "1",
  });
  const filtered = routes.filter((route) => `${route.pickup_location} ${route.destination} ${types[route.route_type]}`.toLowerCase().includes(search.trim().toLowerCase()));

  return <AdminLayout title="Transfer rates">
    <AdminPageHeader eyebrow="Transport management" title="Transfer rates" description={`Set a USD rate per passenger for each transfer direction. The public standard rate serves up to ${standardCapacity} passengers. Larger groups are quoted individually.`}
      actions={<button type="button" onClick={() => setAdding(!adding)} className={button}><Plus size={16} aria-hidden="true" />{adding ? "Close" : "Add route"}</button>} />
    {adding && <div className="mt-5"><RouteEditor types={types} vehicles={vehicles} airport={airport} standardCapacity={standardCapacity} close={() => setAdding(false)} /></div>}
    <div className="mt-6 grid gap-3">
      <label className="grid max-w-md gap-1.5 text-sm font-semibold">Search routes<input type="search" className={input} value={search} onChange={(event) => setSearch(event.target.value)} /></label>
      {filtered.map((route) => <details key={route.id} className={panel}>
        <summary className="cursor-pointer">
          <strong>{route.pickup_location} → {route.destination}</strong>
          <span className="mt-1 block text-sm text-slate-600">{types[route.route_type]} · {route.route_price == null ? "On request" : `USD ${route.route_price} / ${route.route_type === "layover" ? "vehicle" : "passenger"}`} {route.route_type !== "layover" && ` · Round Trip leg: ${route.round_trip_passenger_price == null ? "On request" : `USD ${route.round_trip_passenger_price} / passenger`}`} · up to {route.passenger_capacity} passengers · {route.is_active ? route.passenger_capacity > standardCapacity ? "Custom-quote vehicle" : route.is_verified ? "Published" : "On request" : "Draft / archived"}</span>
        </summary>
        <RouteEditor route={route} types={types} vehicles={vehicles} airport={airport} standardCapacity={standardCapacity} />
      </details>)}
      {!filtered.length && <p className={panel}>No matching routes.</p>}
    </div>

    <section className={`${panel} mt-6`}>
      <h2 className="font-display text-xl font-bold">Service information</h2>
      <form className="mt-4 grid gap-3" onSubmit={(event) => { event.preventDefault(); termForm.patch("/admin/transport-routes/terms", { preserveScroll: true }); }}>
        <div className="grid gap-3 sm:grid-cols-2">
          <Field label="Inclusions, one per line" error={termForm.errors.transfer_inclusions}><textarea className={input} rows={6} value={termForm.data.transfer_inclusions} onChange={(e) => termForm.setData("transfer_inclusions", e.target.value)} /></Field>
          <Field label="Exclusions, one per line" error={termForm.errors.transfer_exclusions}><textarea className={input} rows={6} value={termForm.data.transfer_exclusions} onChange={(e) => termForm.setData("transfer_exclusions", e.target.value)} /></Field>
        </div>
        <label className="flex items-start gap-2 font-semibold"><input type="checkbox" checked={termForm.data.transfer_terms_verified} onChange={(e) => termForm.setData("transfer_terms_verified", e.target.checked)} />Verify and show on the Transfers page</label>
        <button disabled={termForm.processing} className={`${button} justify-self-start`}>Save service information</button>
      </form>
    </section>
    {!!legacyRoutes.length && <details className={`${panel} mt-6`}><summary className="cursor-pointer font-bold">Archived legacy rates ({legacyRoutes.length})</summary><ul className="mt-3 space-y-1 text-sm">{legacyRoutes.map((route) => <li key={route.id}>{route.pickup_location} → {route.destination}</li>)}</ul></details>}
    <details className={`${panel} mt-6`}><summary className="cursor-pointer font-bold">Rental vehicle settings</summary><AdminRentalVehicles vehicles={rentalVehicles} /></details>
  </AdminLayout>;
}

function RouteEditor({ route, types, vehicles, airport, standardCapacity, close }: { route?: Route; types: Props["types"]; vehicles: string[]; airport: string; standardCapacity: number; close?: () => void }) {
  const [preparingImage, setPreparingImage] = useState(false);
  const form = useForm<RouteFormData>({
    ...blank(airport, standardCapacity), ...route,
    pickup_aliases: route?.pickup_aliases?.join("\n") ?? "", destination_aliases: route?.destination_aliases?.join("\n") ?? "",
    route_price: route?.route_price ?? "", round_trip_passenger_price: route?.round_trip_passenger_price ?? "", luggage_capacity: route?.luggage_capacity?.toString() ?? "",
    description: route?.description ?? "", itinerary: route?.itinerary ?? "",
  });
  const { data, setData, errors } = form;
  const lockedPickup = ["arrival", "layover"].includes(data.route_type);
  const lockedDestination = data.route_type === "departure";

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const aliases = (text: string) => [...new Set(text.split("\n").map((line) => line.trim()).filter(Boolean))];
    form.transform((fields) => ({
      ...fields, ...(route ? { _method: "PATCH" } : {}),
      night_start: fields.night_start.slice(0, 5), night_end: fields.night_end.slice(0, 5),
      pickup_location: lockedPickup ? airport : fields.pickup_location,
      destination: lockedDestination ? airport : fields.destination,
      pickup_aliases: aliases(fields.pickup_aliases), destination_aliases: aliases(fields.destination_aliases),
    }));
    form.post(route ? `/admin/transport-routes/${route.id}` : "/admin/transport-routes", { forceFormData: true, preserveScroll: true, onSuccess: close });
  }

  return <form onSubmit={submit} className="mt-4 grid gap-4 border-t border-slate-200 pt-4">
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <Field label="Service type" error={errors.route_type}><select className={input} value={data.route_type} onChange={(e) => setData("route_type", e.target.value)}>{Object.entries(types).map(([key, title]) => <option key={key} value={key}>{key === "layover" ? "Special layover package" : title}</option>)}</select></Field>
      <Field label="Pickup" error={errors.pickup_location}><input required maxLength={190} className={input} readOnly={lockedPickup} value={lockedPickup ? airport : data.pickup_location} onChange={(e) => setData("pickup_location", e.target.value)} /></Field>
      <Field label={data.route_type === "layover" ? "Package name" : "Destination"} error={errors.destination}><input required maxLength={190} className={input} readOnly={lockedDestination} value={lockedDestination ? airport : data.destination} onChange={(e) => setData("destination", e.target.value)} /></Field>
      <Field label={data.route_type === "layover" ? "USD per vehicle" : "One-way price (USD per passenger)"} error={errors.route_price}><input type="number" min="0.01" step="0.01" className={input} value={data.route_price} onChange={(e) => setData("route_price", e.target.value)} required={data.is_verified && data.route_type === "layover"} /></Field>
      {data.route_type !== "layover" && <div>
        <Field label="Round Trip leg (USD per passenger)" error={errors.round_trip_passenger_price}><input type="number" min="0.01" step="0.01" className={input} value={data.round_trip_passenger_price} onChange={(e) => setData("round_trip_passenger_price", e.target.value)} /></Field>
        <p className="mt-1 text-xs text-slate-600">Applies from pickup to destination. Set the other leg on the reverse route.</p>
      </div>}
      <Field label="Passenger capacity" error={errors.passenger_capacity}><input type="number" min="1" max="100" required className={input} value={data.passenger_capacity || ""} onChange={(e) => setData("passenger_capacity", Number(e.target.value))} /></Field>
      <Field label="Vehicle category" error={errors.vehicle_category}><select className={`${input} capitalize`} value={data.vehicle_category} onChange={(e) => setData("vehicle_category", e.target.value)}>{vehicles.map((vehicle) => <option key={vehicle} value={vehicle}>{vehicle.replaceAll("-", " ")}</option>)}</select></Field>
      <Field label="Luggage capacity (optional)" error={errors.luggage_capacity}><input type="number" min="0" max="100" className={input} placeholder="Confirm with guest" value={data.luggage_capacity} onChange={(e) => setData("luggage_capacity", e.target.value)} /></Field>
      <Field label="Destination image" error={errors.image}><input type="file" accept="image/jpeg,image/png,image/webp" className={input} onChange={async (e) => { const file = e.target.files?.[0] ?? null; if (!file) { setData("image", null); return; } setPreparingImage(true); try { setData("image", await compressImageForUpload(file)); } catch { showImageCompressionError(); setData("image", null); e.target.value = ""; } finally { setPreparingImage(false); } }} />{preparingImage && <span role="status" className="text-xs text-slate-500">Compressing image…</span>}</Field>
      <Field label="Display order" error={errors.sort_order}><input type="number" min="0" max="9999" required className={input} value={data.sort_order} onChange={(e) => setData("sort_order", Number(e.target.value))} /></Field>
    </div>
    <details open={Boolean(errors.pickup_aliases || errors.destination_aliases || Object.keys(errors).some((key) => key.startsWith("pickup_aliases.") || key.startsWith("destination_aliases."))) || undefined}>
      <summary className="cursor-pointer font-semibold">Location aliases</summary>
      <div className="mt-3 grid gap-3 sm:grid-cols-2">
        <Field label="Pickup aliases, one per line" error={errors.pickup_aliases || Object.entries(errors).find(([key]) => key.startsWith("pickup_aliases."))?.[1]}>
          <textarea className={input} rows={2} value={data.pickup_aliases} onChange={(e) => setData("pickup_aliases", e.target.value)} />
        </Field>
        <Field label="Destination aliases, one per line" error={errors.destination_aliases || Object.entries(errors).find(([key]) => key.startsWith("destination_aliases."))?.[1]}>
          <textarea className={input} rows={2} value={data.destination_aliases} onChange={(e) => setData("destination_aliases", e.target.value)} />
        </Field>
      </div>
    </details>
    <div className="flex flex-wrap gap-4 text-sm font-semibold">
      {([["is_verified", "Rate verified"], ["is_active", "Publish route"], ["is_featured", "Feature destination"]] as const).map(([key, label]) => <label key={key} className="inline-flex items-center gap-2"><input type="checkbox" checked={data[key]} onChange={(e) => setData(key, e.target.checked)} />{label}</label>)}
    </div>
    <details open={Boolean(errors.child_seat_capacity || errors.child_seat_fee || errors.night_surcharge || errors.night_start || errors.night_end) || undefined}>
      <summary className="cursor-pointer font-semibold">Optional service charges</summary>
      <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <Field label="Child seats available per vehicle" error={errors.child_seat_capacity}><input type="number" min="0" max="20" className={input} value={data.child_seat_capacity} onChange={(e) => setData("child_seat_capacity", Number(e.target.value))} /></Field>
        <Field label="USD per child seat, per leg" error={errors.child_seat_fee}><input type="number" min="0" step="0.01" className={input} value={data.child_seat_fee} onChange={(e) => setData("child_seat_fee", e.target.value)} /></Field>
        <Field label="USD night fee, per leg" error={errors.night_surcharge}><input type="number" min="0" step="0.01" className={input} value={data.night_surcharge} onChange={(e) => setData("night_surcharge", e.target.value)} /></Field>
        <Field label="Night starts" error={errors.night_start}><input type="time" className={input} value={data.night_start.slice(0, 5)} onChange={(e) => setData("night_start", e.target.value)} /></Field>
        <Field label="Night ends" error={errors.night_end}><input type="time" className={input} value={data.night_end.slice(0, 5)} onChange={(e) => setData("night_end", e.target.value)} /></Field>
      </div>
    </details>
    {data.route_type === "layover" && <div className="grid gap-3 sm:grid-cols-2">
      <Field label="Suggested itinerary, one stop per line" error={errors.itinerary}><textarea className={input} rows={4} value={data.itinerary} onChange={(e) => setData("itinerary", e.target.value)} /></Field>
      <Field label="Package information" error={errors.description}><textarea className={input} rows={4} value={data.description} onChange={(e) => setData("description", e.target.value)} /></Field>
    </div>}
    <div className="flex flex-wrap gap-2">
      <button disabled={form.processing || preparingImage} className={button}>{preparingImage ? "Compressing image…" : "Save rate"}</button>
      {route?.is_active && <button type="button" className="rounded-xl border px-4 py-2 text-sm font-semibold text-rose-700" onClick={() => window.confirm("Archive this rate?") && router.delete(`/admin/transport-routes/${route.id}`, { preserveScroll: true })}>Archive rate</button>}
    </div>
  </form>;
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return <label className="grid min-w-0 gap-1.5 self-start text-sm font-semibold text-slate-700">{label}{children}{error && <span role="alert" className="text-rose-700">{error}</span>}</label>;
}
