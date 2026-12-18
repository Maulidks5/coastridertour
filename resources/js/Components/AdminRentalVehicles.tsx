import { type FormEvent, type ReactNode, useState } from "react";
import { useForm } from "@inertiajs/react";
import { compressImageForUpload, showImageCompressionError } from "@/lib/compressImageForUpload";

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

const input = "w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus-visible:outline-2 focus-visible:outline-[var(--ocean)]";

export function AdminRentalVehicles({ vehicles }: { vehicles: RentalVehicle[] }) {
  return (
    <section className="mt-6 rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
      <h2 className="font-display text-xl font-bold text-[var(--ocean)]">Car hire vehicles & daily rates</h2>
      <p className="mt-1 text-sm text-slate-600">Add a fleet photo and set a separate daily rate for each hire option. Leave a rate blank to take quote requests for that option.</p>
      <div className="mt-5 grid gap-4 xl:grid-cols-2">
        {vehicles.map((vehicle) => <VehicleEditor key={vehicle.id} vehicle={vehicle} />)}
      </div>
    </section>
  );
}

function VehicleEditor({ vehicle }: { vehicle: RentalVehicle }) {
  const [preparingImage, setPreparingImage] = useState(false);
  const form = useForm({
    name: vehicle.name,
    passengers: vehicle.passengers,
    currency: vehicle.currency,
    self_drive_rate: vehicle.selfDriveRate?.toString() ?? "",
    with_driver_rate: vehicle.withDriverRate?.toString() ?? "",
    image: null as File | null,
  });

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const image = event.currentTarget.elements.namedItem("image");
    form.post(`/admin/rental-vehicles/${vehicle.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        form.setData("image", null);
        if (image instanceof HTMLInputElement) image.value = "";
      },
    });
  }

  return (
    <form onSubmit={submit} className="rounded-2xl border border-slate-200 bg-slate-50 p-4">
      <div className="mb-4 flex items-center gap-3">
        <img src={vehicle.image} alt={vehicle.name} className="h-14 w-20 rounded-lg object-cover" />
        <h3 className="font-bold text-[var(--ocean)]">{vehicle.name}</h3>
      </div>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label="Vehicle name"><input className={input} required maxLength={100} value={form.data.name} onChange={(e) => form.setData("name", e.target.value)} /></Field>
        <Field label="Passenger seats"><input className={input} required type="number" min={1} max={100} value={form.data.passengers} onChange={(e) => form.setData("passengers", e.target.valueAsNumber || 1)} /></Field>
        <Field label="Self-drive per day"><input className={input} type="number" min="0.01" max="999999.99" step="0.01" placeholder="On request" value={form.data.self_drive_rate} onChange={(e) => form.setData("self_drive_rate", e.target.value)} /></Field>
        <Field label="With driver per day"><input className={input} type="number" min="0.01" max="999999.99" step="0.01" placeholder="On request" value={form.data.with_driver_rate} onChange={(e) => form.setData("with_driver_rate", e.target.value)} /></Field>
        <Field label="Currency"><select className={input} required value={form.data.currency} onChange={(e) => form.setData("currency", e.target.value)}>{["USD", "TZS", "EUR", "GBP"].map((currency) => <option key={currency}>{currency}</option>)}</select></Field>
        <Field label="Replace vehicle photo"><input name="image" className={input} type="file" accept="image/jpeg,image/png,image/webp" onChange={async (e) => { const file = e.target.files?.[0] ?? null; if (!file) { form.setData("image", null); return; } setPreparingImage(true); try { form.setData("image", await compressImageForUpload(file)); } catch { showImageCompressionError(); form.setData("image", null); e.target.value = ""; } finally { setPreparingImage(false); } }} />{preparingImage && <span role="status" className="text-xs text-slate-500">Compressing image…</span>}</Field>
      </div>
      {Object.keys(form.errors).length > 0 && <ul role="alert" className="mt-3 list-disc pl-5 text-sm text-red-700">{Object.values(form.errors).map((error, i) => <li key={i}>{error}</li>)}</ul>}
      <button disabled={form.processing || preparingImage} className="mt-4 rounded-xl bg-[var(--ocean)] px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50">
        {preparingImage ? "Compressing image…" : form.processing ? "Saving…" : "Save rental rates"}
      </button>
    </form>
  );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
  return <label className="grid content-start gap-1.5 text-sm font-semibold text-slate-800"><span>{label}</span>{children}</label>;
}
