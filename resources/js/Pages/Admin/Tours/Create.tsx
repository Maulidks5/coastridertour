import { type FormEvent, type ReactNode, useRef, useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { AdminLayout } from "@/Components/AdminLayout";
import { compressImageForUpload, showImageCompressionError } from "@/lib/compressImageForUpload";

type Props = {
  categories: Array<{ id: number; name: string }>;
  defaultCategoryId: number | null;
  defaultType: "safari" | "zanzibar_tour";
};

type Price = number | "";
const sharedExtraPrices = {
  shared_group_adult_price: "Shared price per adult for 6+ travellers",
  shared_child_price: "Shared price per child",
} as const;
const privateExtraPrices = {
  private_3_4_price: "Private group of 3–4",
  private_5_6_price: "Private group of 5–6",
  private_7_10_price: "Private group of 7–10",
  private_child_supplement: "Private child supplement",
} as const;
const advancedFields = [
  "slug", "description", "pickup_details", "experience_type", "minimum_age", "difficulty", "shared_infant_price",
  ...Object.keys(sharedExtraPrices), ...Object.keys(privateExtraPrices),
];

export default function CreateTour({ categories, defaultCategoryId, defaultType }: Props) {
  const isSafari = defaultType === "safari";
  const title = isSafari ? "Add Safari" : "Add Tour";
  const advanced = useRef<HTMLDetailsElement>(null);
  const [preparingImage, setPreparingImage] = useState(false);
  const form = useForm({
    tour_category_id: defaultCategoryId ?? categories[0]?.id ?? 0,
    title: "",
    experience_type: defaultType as "safari" | "zanzibar_tour" | "water_sport" | "kilimanjaro",
    excerpt: "",
    description: "",
    duration: "",
    location: "",
    meeting_location: "",
    important_information: "",
    pricing_unit: "person",
    price: 0,
    operator_verified: false,
    departure_location: "",
    safari_type: "",
    cover_image: null as File | null,
    currency: "USD",
    pricing: "shared" as "shared" | "private" | "both" | "quote",
    shared_adult_price: "" as Price,
    safari_private_price: "" as Price,
    shared_group_adult_price: "" as Price,
    shared_child_price: "" as Price,
    shared_infant_price: "" as Price,
    private_1_2_price: "" as Price,
    private_3_4_price: "" as Price,
    private_5_6_price: "" as Price,
    private_7_10_price: "" as Price,
    private_child_supplement: "" as Price,
    pickup_details: "",
    minimum_age: "" as number | "",
    difficulty: "",
    is_popular: false,
    is_featured: false,
    slug: "",
  });
  const { data, setData, errors } = form;
  const isZanzibar = data.experience_type === "zanzibar_tour" || data.experience_type === "water_sport";
  const shared = !isSafari && !isZanzibar && (data.pricing === "shared" || data.pricing === "both");
  const privateGroup = !isSafari && !isZanzibar && (data.pricing === "private" || data.pricing === "both");

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const publish = (event.nativeEvent as SubmitEvent).submitter?.getAttribute("value") === "publish";
    form.clearErrors();

    if (publish) {
      const priceErrors: Partial<Record<"shared_adult_price" | "private_1_2_price", string>> = {};
      if (shared && Number(data.shared_adult_price) <= 0) {
        priceErrors.shared_adult_price = "Enter the shared price per adult.";
      }
      if (privateGroup && Number(data.private_1_2_price) <= 0) {
        priceErrors.private_1_2_price = "Enter the private price for 1–2 guests.";
      }
      if (Object.keys(priceErrors).length) {
        form.setError(priceErrors);
        return;
      }
    }

    form.transform(({ pricing: _pricing, ...fields }) => ({
      ...fields,
      slug: slugify(fields.slug || fields.title),
      description: fields.description.trim() || fields.excerpt,
      price: isZanzibar ? fields.price : 0,
      pricing_unit: isZanzibar ? fields.pricing_unit : null,
      shared_available: shared,
      shared_adult_price: isSafari || shared ? fields.shared_adult_price : null,
      safari_private_price: isSafari ? fields.safari_private_price : null,
      shared_group_adult_price: shared ? fields.shared_group_adult_price : null,
      shared_child_price: shared ? fields.shared_child_price : null,
      shared_infant_price: shared ? fields.shared_infant_price : null,
      private_available: privateGroup,
      private_1_2_price: privateGroup ? fields.private_1_2_price : null,
      private_3_4_price: privateGroup ? fields.private_3_4_price : null,
      private_5_6_price: privateGroup ? fields.private_5_6_price : null,
      private_7_10_price: privateGroup ? fields.private_7_10_price : null,
      private_child_supplement: privateGroup ? fields.private_child_supplement : null,
      large_group_quote: true,
      is_published: publish,
    }));
    form.post("/admin/tours", {
      forceFormData: true,
      onError: (validationErrors) => {
        if (advanced.current && Object.keys(validationErrors).some((key) => advancedFields.includes(key))) {
          advanced.current.open = true;
        }
      },
    });
  }

  function priceField(
    name: "shared_adult_price" | "safari_private_price" | "private_1_2_price" | "shared_infant_price" | keyof typeof sharedExtraPrices | keyof typeof privateExtraPrices,
    label: string,
  ) {
    return (
      <Field key={name} label={label} error={errors[name]}>
        <input
          type="number" inputMode="decimal" min={isSafari ? "0.01" : "0"} max={isSafari ? "1999999.99" : "99999999"} step="0.01"
          value={data[name]} onChange={(e) => setData(name, e.target.value === "" ? "" : e.target.valueAsNumber)}
          className={input}
        />
      </Field>
    );
  }

  return (
    <AdminLayout title={title}>
      <Link href={`/admin/tours?type=${isSafari ? "safari" : "tour"}`} className="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--ocean)]">
        <ArrowLeft className="h-4 w-4" /> All {isSafari ? "safaris" : "tours"}
      </Link>
      <h1 className="mt-3 font-display text-3xl font-bold md:text-4xl">{title}</h1>

      <form onSubmit={submit} className="mt-6 grid max-w-4xl gap-5">
        <section className={panel}>
          <h2 className={heading}>{isSafari ? "Safari details" : "Tour details"}</h2>
          <Field label={isSafari ? "Safari name" : "Tour name"} error={errors.title}>
            <input required maxLength={160} value={data.title} onChange={(e) => setData("title", e.target.value)} className={input} placeholder={isSafari ? "1-Day Mikumi Safari" : "Stone Town Walking Tour"} />
          </Field>
          <div className={columns}>
            <Field label="Location" error={errors.location}>
              <input required maxLength={160} value={data.location} onChange={(e) => setData("location", e.target.value)} className={input} placeholder={isSafari ? "Mikumi National Park" : "Stone Town, Zanzibar"} />
            </Field>
            <Field label="Duration" error={errors.duration}>
              <input required maxLength={80} value={data.duration} onChange={(e) => setData("duration", e.target.value)} className={input} placeholder={isSafari ? "1 day" : "3 hours"} />
            </Field>
          </div>
          {isSafari && <div className={columns}>
            <Field label="Departure location" error={errors.departure_location}>
              <input value={data.departure_location} maxLength={160} onChange={(e) => setData("departure_location", e.target.value)} className={input} placeholder="Zanzibar" />
            </Field>
            <Field label="Safari type" error={errors.safari_type}>
              <input value={data.safari_type} maxLength={120} onChange={(e) => setData("safari_type", e.target.value)} className={input} placeholder="Fly-in Safari" />
            </Field>
          </div>}
          <Field label="Short description" error={errors.excerpt}>
            <textarea required maxLength={500} rows={3} value={data.excerpt} onChange={(e) => setData("excerpt", e.target.value)} className={input} />
          </Field>
          <Field label="Cover image (optional)" error={errors.cover_image}>
            <input type="file" accept="image/jpeg,image/png,image/webp" onChange={async (e) => { const file = e.target.files?.[0] ?? null; if (!file) { setData("cover_image", null); return; } setPreparingImage(true); try { setData("cover_image", await compressImageForUpload(file)); } catch { showImageCompressionError(); setData("cover_image", null); e.target.value = ""; } finally { setPreparingImage(false); } }} className={`${input} file:mr-3 file:font-semibold`} />
            <span className="text-xs font-normal text-slate-600">JPG, PNG or WebP. Images over 2 MB are compressed automatically.{preparingImage ? " Compressing…" : " A default image is used if you leave this blank."}</span>
          </Field>
          {(!isSafari || !defaultCategoryId || errors.tour_category_id) && categories.length > 0 && (
            <Field label="Category" error={errors.tour_category_id}>
              <select value={data.tour_category_id} onChange={(e) => setData("tour_category_id", Number(e.target.value))} className={input}>
                {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
              </select>
            </Field>
          )}
        </section>

        <section className={panel}>
          <h2 className={heading}>Pricing</h2>
          {isSafari && <p className="text-sm text-slate-600">Enter a rate for each option you offer. Leave the other blank. If both are blank, guests can request a custom quote.</p>}
          <div className={columns}>
            {isSafari ? <>
              {priceField("shared_adult_price", "Shared price per person")}
              {priceField("safari_private_price", "Private price per person")}
            </> : isZanzibar ? <>
              <Field label="Starting price" error={errors.price}><input type="number" min="0" max="99999999" step="0.01" value={data.price} onChange={(e) => setData("price", Number(e.target.value))} className={input} /></Field>
              <Field label="Pricing unit" error={errors.pricing_unit}><select value={data.pricing_unit} onChange={(e) => setData("pricing_unit", e.target.value)} className={input}><option value="person">Per person</option><option value="quad">Per quad</option><option value="group">Per group</option></select></Field>
            </> : <Field label="Pricing type">
              <select value={data.pricing} onChange={(e) => setData("pricing", e.target.value as typeof data.pricing)} className={input}>
                <option value="shared">Per person</option>
                <option value="private">Per group</option>
                <option value="both">Per person and per group</option>
                <option value="quote">Price on request</option>
              </select>
            </Field>}
            <Field label="Currency" error={errors.currency}>
              <select value={data.currency} onChange={(e) => setData("currency", e.target.value)} className={input}>
                <option>USD</option><option>TZS</option><option>EUR</option>
              </select>
            </Field>
            {shared && priceField("shared_adult_price", "Shared price per adult")}
            {privateGroup && priceField("private_1_2_price", "Private price per group (1–2 guests)")}
          </div>
        </section>

        {isZanzibar && <section className={panel}>
          <Field label="Meeting location" error={errors.meeting_location}><input maxLength={255} value={data.meeting_location} onChange={(e) => setData("meeting_location", e.target.value)} className={input} /></Field>
          <Field label="Important information" error={errors.important_information}><textarea maxLength={3000} rows={3} value={data.important_information} onChange={(e) => setData("important_information", e.target.value)} className={input} /></Field>
          <Field label="I verified admissions, inclusions and operator requirements before publication" error={errors.operator_verified}><input type="checkbox" checked={data.operator_verified} onChange={(e) => setData("operator_verified", e.target.checked)} /></Field>
        </section>}
        <details ref={advanced} className="rounded-2xl border border-slate-200 bg-white shadow-sm" onInvalid={(event) => { event.currentTarget.open = true; }}>
          <summary className="cursor-pointer rounded-2xl px-5 py-4 font-semibold text-[var(--ocean)]">Additional details</summary>
          <div className="grid gap-5 border-t border-slate-100 p-5">
            <Field label="Full description" error={errors.description}>
              <textarea maxLength={10000} rows={4} value={data.description} onChange={(e) => setData("description", e.target.value)} className={input} />
            </Field>
            <Field label="Pickup details" error={errors.pickup_details}>
              <textarea maxLength={3000} rows={2} value={data.pickup_details} onChange={(e) => setData("pickup_details", e.target.value)} className={input} />
            </Field>
            <Field label="Custom URL slug" error={errors.slug}>
              <input maxLength={180} value={data.slug} onChange={(e) => setData("slug", e.target.value)} className={input} placeholder={slugify(data.title)} />
            </Field>
            {!isSafari && (
              <div className={columns}>
                <Field label="Experience type" error={errors.experience_type}>
                  <select value={data.experience_type} onChange={(e) => setData("experience_type", e.target.value as typeof data.experience_type)} className={input}>
                    <option value="zanzibar_tour">Zanzibar tour</option>
                    <option value="water_sport">Water sport</option>
                    <option value="kilimanjaro">Kilimanjaro trek</option>
                  </select>
                </Field>
                <Field label="Minimum age" error={errors.minimum_age}>
                  <input type="number" min="0" max="100" value={data.minimum_age} onChange={(e) => setData("minimum_age", e.target.value === "" ? "" : e.target.valueAsNumber)} className={input} />
                </Field>
                <Field label="Difficulty" error={errors.difficulty}>
                  <select value={data.difficulty} onChange={(e) => setData("difficulty", e.target.value)} className={input}>
                    <option value="">Default</option><option>Easy</option><option>Moderate</option><option>Advanced</option><option>Varies</option>
                  </select>
                </Field>
              </div>
            )}
            {!isSafari && !isZanzibar && <div className={columns}>
              {shared && (Object.keys(sharedExtraPrices) as Array<keyof typeof sharedExtraPrices>).map((key) => priceField(key, sharedExtraPrices[key]))}
              {shared && priceField("shared_infant_price", "Shared price per infant (0–3 years)")}
              {privateGroup && (Object.keys(privateExtraPrices) as Array<keyof typeof privateExtraPrices>).map((key) => priceField(key, privateExtraPrices[key]))}
            </div>}
            <div className={columns}>
              <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" checked={data.is_popular} onChange={(e) => setData("is_popular", e.target.checked)} /> Mark as popular</label>
              <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" checked={data.is_featured} onChange={(e) => setData("is_featured", e.target.checked)} /> {isSafari ? "Show in Safari Ideas" : "Feature on homepage"}</label>
            </div>
          </div>
        </details>

        {!categories.length && <p className="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Create an active <Link href="/admin/cms/categories" className="font-bold underline">category</Link> before adding {isSafari ? "a safari" : "a tour"}.</p>}
        <p className="text-sm text-slate-600">Add the itinerary, what’s included and extra photos on the edit screen after saving.</p>
        <div className="flex flex-wrap gap-3">
          <button type="submit" value="draft" disabled={form.processing || preparingImage || !categories.length} className="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-700 disabled:opacity-50">Save as Draft</button>
          <button type="submit" value="publish" disabled={form.processing || preparingImage || !categories.length} className="rounded-xl bg-[var(--ocean)] px-5 py-3 text-sm font-bold text-white disabled:opacity-50">Publish</button>
          {form.processing && <p role="status" className="self-center text-sm text-slate-600">Saving…</p>}
        </div>
      </form>
    </AdminLayout>
  );
}

const input = "min-w-0 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base font-normal text-slate-900 outline-none focus:border-[var(--turquoise)] sm:text-sm";
const heading = "font-display text-xl font-bold text-[var(--ocean)]";
const panel = "grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6";
const columns = "grid gap-4 sm:grid-cols-2";

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return (
    <label className="grid min-w-0 gap-1.5 text-sm font-semibold text-slate-700">
      <span>{label}</span>
      {children}
      {error && <span role="alert" className="text-xs text-rose-700">{error}</span>}
    </label>
  );
}

function slugify(value: string) {
  return value.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLowerCase()
    .replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
}
