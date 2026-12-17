import type { TourPlan } from "@/Components/ZanzibarTripFields";
import { control, Field } from "@/Components/ZanzibarTripFields";

export type ZanzibarPolicy = {
  shared?: TourPlan;
  private?: TourPlan;
  adult_age?: number | null;
  child_age?: number | null;
  min_age?: number | null;
  guardian_age?: number | null;
  min_guests?: number | null;
  max_guests?: number | null;
  occupancy?: number | null;
  driver_age?: number | null;
  passenger_age?: number | null;
  driver_requirements?: string;
  supplier_verified?: boolean;
  age_policy_verified?: boolean;
  pickup_zones?: string[];
  valid_from?: string | null;
  valid_until?: string | null;
  transfers?: { area: string; seats: number | null; rate: number | null }[];
  extras?: { name: string; rate: number | null }[];
};

type Props = { policy: ZanzibarPolicy; set: (policy: ZanzibarPolicy) => void; areas: string[]; errors: Record<string, string | undefined> };
const numeric = (value: string) => value === "" ? null : Number(value);
const planFields = [["fixed", "Fixed price per person"], ["tiered", "Adult tiers per person"], ["vehicle", "Per quad"], ["group", "Per group"], ["quote", "Custom quotation"]];
const numberFields = [
  ["child_age", "Child rate starts at age"], ["adult_age", "Adult rate starts at age"],
  ["min_age", "Verified minimum age"], ["guardian_age", "Minimum supervising adult age"],
  ["min_guests", "Minimum group size"], ["max_guests", "Maximum travelers"],
  ["occupancy", "Maximum occupancy per quad"], ["driver_age", "Minimum driver age"], ["passenger_age", "Minimum passenger age"],
] as const;

export function AdminZanzibarPricing({ policy, set, areas, errors }: Props) {
  function monetary(label: string, value: number | null | undefined, update: (value: number | null) => void, error?: string) {
    return <Field label={label} error={error}><input type="number" min={0} step="0.01" value={value ?? ""} onChange={(e) => update(numeric(e.target.value))} className={control} /></Field>;
  }
  return <section className="grid gap-5 rounded-3xl border border-slate-200 bg-white p-5 md:p-7">
    <div><h2 className="font-display text-2xl font-bold">Zanzibar quote pricing</h2><p className="text-sm text-slate-600">Leave an unknown rate blank. Enter 0 only for a verified zero charge.</p></div>
    {errors.zanzibar_pricing && <p role="alert" className="text-sm text-rose-800">{errors.zanzibar_pricing}</p>}
    {(["shared", "private"] as const).map((key) => {
      const plan = policy[key] ?? { model: "quote", infant_policy: "request" };
      const update = (change: Partial<TourPlan>) => set({ ...policy, [key]: { ...plan, ...change } });
      const error = (field: string) => errors[`zanzibar_pricing.${key}.${field}`];
      return <fieldset key={key} className="grid gap-4 rounded-xl border border-slate-200 p-4 sm:grid-cols-2">
        <legend className="px-2 font-bold capitalize">{key === "shared" && plan.model === "group" ? "Private group pricing" : `${key} experience`}</legend>
        <Field label="Pricing model" error={error("model")}><select value={plan.model} onChange={(e) => update({ model: e.target.value })} className={control}>
          {planFields.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
        </select></Field>
        {["fixed", "vehicle", "group"].includes(plan.model) && monetary("Unit price", plan.rate, (rate) => update({ rate }), error("rate"))}
        {plan.model === "tiered" && <div className="grid gap-3 sm:col-span-2 sm:grid-cols-4">
          {["1 adult", "2 adults", "3 adults", "4+ adults"].map((label, i) => <div key={label}>{monetary(label, plan.tiers?.[i], (rate) =>
            update({ tiers: Array.from({ length: 4 }, (_, j) => i === j ? rate : plan.tiers?.[j] ?? null) }), error(`tiers.${i}`))}</div>)}
        </div>}
        {["fixed", "tiered"].includes(plan.model) && monetary("Fixed child price", plan.child, (child) => update({ child }), error("child"))}
        <Field label="Infant policy" error={error("infant_policy")}><select value={plan.infant_policy ?? "request"} onChange={(e) => update({ infant_policy: e.target.value })} className={control}>
          <option value="request">On request</option><option value="free">Verified free</option><option value="fixed">Fixed price</option><option value="prohibited">Ineligible</option>
        </select></Field>
        {plan.infant_policy === "fixed" && monetary("Infant price", plan.infant, (infant) => update({ infant }), error("infant"))}
      </fieldset>;
    })}
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {numberFields.map(([key, label]) => <Field key={key} label={label} error={errors[`zanzibar_pricing.${key}`]}>
        <input type="number" min={0} value={policy[key] ?? ""} onChange={(e) => set({ ...policy, [key]: numeric(e.target.value) })} className={control} />
      </Field>)}
      {(["valid_from", "valid_until"] as const).map((key) => <Field key={key} label={key === "valid_from" ? "Rates valid from" : "Rates valid through"} error={errors[`zanzibar_pricing.${key}`]}>
        <input type="date" value={policy[key] ?? ""} onChange={(e) => set({ ...policy, [key]: e.target.value || null })} className={control} />
      </Field>)}
      <Field label="Quad driving and licence requirements" error={errors["zanzibar_pricing.driver_requirements"]}><textarea value={policy.driver_requirements ?? ""} maxLength={500} onChange={(e) => set({ ...policy, driver_requirements: e.target.value })} className={control} /></Field>
    </div>
    {policy.pickup_zones !== undefined && <fieldset className="grid gap-2 rounded-xl border border-slate-200 p-4">
      <legend className="px-2 font-bold">Hotel zones eligible for these excursion rates</legend>
      {areas.map((area) => <label key={area} className="flex items-center gap-2 text-sm"><input type="checkbox" checked={policy.pickup_zones?.includes(area) ?? false} onChange={(e) => set({ ...policy, pickup_zones: e.target.checked ? [...policy.pickup_zones ?? [], area] : policy.pickup_zones?.filter((item) => item !== area) })} />{area}</label>)}
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={policy.age_policy_verified ?? false} onChange={(e) => set({ ...policy, age_policy_verified: e.target.checked })} />Child and infant policies verified</label>
    </fieldset>}
    <fieldset className="grid gap-3 rounded-xl border border-slate-200 p-4"><legend className="px-2 font-bold">Optional hotel transport charges</legend>
      <p className="text-sm text-slate-600">Only add charges for transport billed separately from the tour.</p>
      {(policy.transfers ?? []).map((row, index) => {
        const change = (values: Partial<typeof row>) => set({ ...policy, transfers: policy.transfers?.map((entry, i) => i === index ? { ...entry, ...values } : entry) });
        return <div key={index} className="grid items-end gap-2 sm:grid-cols-4">
          <Field label="Area" error={errors[`zanzibar_pricing.transfers.${index}.area`]}><select className={control} value={row.area} onChange={(e) => change({ area: e.target.value })}>{areas.map((area) => <option key={area}>{area}</option>)}</select></Field>
          <Field label="Seats per vehicle" error={errors[`zanzibar_pricing.transfers.${index}.seats`]}><input type="number" min={1} className={control} value={row.seats ?? ""} onChange={(e) => change({ seats: numeric(e.target.value) })} /></Field>
          {monetary("One-way price per vehicle", row.rate, (rate) => change({ rate }), errors[`zanzibar_pricing.transfers.${index}.rate`])}
          <button type="button" className="px-3 py-2 text-sm underline" onClick={() => set({ ...policy, transfers: policy.transfers?.filter((_, i) => i !== index) })}>Remove</button>
        </div>;
      })}
      <button type="button" disabled={(policy.transfers?.length ?? 0) >= areas.length} onClick={() => set({ ...policy, transfers: [...policy.transfers ?? [], { area: areas.find((area) => !policy.transfers?.some((item) => item.area === area)) ?? "", seats: null, rate: null }] })} className="justify-self-start text-sm font-bold underline">Add transfer rate</button>
    </fieldset>
    <fieldset className="grid gap-3 rounded-xl border border-slate-200 p-4"><legend className="px-2 font-bold">Optional services</legend>
      {(policy.extras ?? []).map((row, index) => {
        const change = (values: Partial<typeof row>) => set({ ...policy, extras: policy.extras?.map((entry, i) => i === index ? { ...entry, ...values } : entry) });
        return <div key={index} className="grid items-end gap-2 sm:grid-cols-3">
          <Field label="Service name" error={errors[`zanzibar_pricing.extras.${index}.name`]}><input value={row.name} maxLength={100} onChange={(e) => change({ name: e.target.value })} className={control} /></Field>
          {monetary("Price per request", row.rate, (rate) => change({ rate }), errors[`zanzibar_pricing.extras.${index}.rate`])}
          <button type="button" className="px-3 py-2 text-sm underline" onClick={() => set({ ...policy, extras: policy.extras?.filter((_, i) => i !== index) })}>Remove</button>
        </div>;
      })}
      <button type="button" disabled={(policy.extras?.length ?? 0) >= 15} onClick={() => set({ ...policy, extras: [...policy.extras ?? [], { name: "", rate: null }] })} className="justify-self-start text-sm font-bold underline">Add optional service</button>
    </fieldset>
    <label className="flex items-center gap-2 text-sm font-bold"><input type="checkbox" checked={!!policy.supplier_verified} onChange={(e) => set({ ...policy, supplier_verified: e.target.checked })} /> Supplier rates, inclusions, age rules and capacity verified</label>
  </section>;
}
