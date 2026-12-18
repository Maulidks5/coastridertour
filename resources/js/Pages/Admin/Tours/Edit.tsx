import { AdminZanzibarPricing, type ZanzibarPolicy } from "@/Components/AdminZanzibarPricing";
import { FormEvent, useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ExternalLink, Save, Trash2 } from "lucide-react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminTourContentEditor } from "@/Components/AdminTourContentEditor";
import { AdminTourGalleryEditor } from "@/Components/AdminTourGalleryEditor";
import { compressImageForUpload, showImageCompressionError } from "@/lib/compressImageForUpload";

type TourForm = {
  tour_category_id: number;
  experience_type: string;
  title: string;
  slug: string;
  excerpt: string;
  description: string;
  duration: string;
  location: string;
  price: number;
  pricing_unit: string;
  zanzibar_pricing?: ZanzibarPolicy | null;
  sort_order: number;
  catalogue_status?: string;
  meeting_location: string;
  important_information: string;
  operator_verified: boolean;
  shared_available: boolean;
  shared_adult_price: number | "";
  safari_private_price: number | "";
  shared_group_adult_price: number | "";
  shared_child_price: number | "";
  shared_infant_price: number | "";
  private_available: boolean;
  private_1_2_price: number | "";
  private_3_4_price: number | "";
  private_5_6_price: number | "";
  private_7_10_price: number | "";
  private_child_supplement: number | "";
  large_group_quote: boolean;
  currency: string;
  minimum_age: number | "";
  difficulty: string;
  pickup_details: string;
  departure_location: string;
  safari_type: string;
  meta_title: string;
  meta_description: string;
  cover_image: File | null;
  is_featured: boolean;
  is_popular: boolean;
  is_published: boolean;
};

type Props = {
  tour: TourForm & {
    id: number;
    cover_image_path: string | null;
    highlights: string[];
    included: string[];
    not_included: string[];
    itinerary: Array<{ time: string | null; title: string; description: string | null }>;
    faqs: Array<{ question: string; answer: string }>;
    images: Array<{ id: number; path: string; alt_text: string | null; sort_order: number }>;
  };
  categories: Array<{ id: number; name: string }>;
  hasBookingHistory: boolean;
  canManagePricing: boolean;
  transferAreas: string[];
};

export default function AdminTourEdit({ tour, categories, hasBookingHistory, canManagePricing, transferAreas }: Props) {
  const [preparingImage, setPreparingImage] = useState(false);
  const { data, setData, post, transform, processing, errors } = useForm<TourForm>({
    tour_category_id: tour.tour_category_id,
    experience_type: tour.experience_type,
    title: tour.title,
    slug: tour.slug,
    excerpt: tour.excerpt,
    description: tour.description,
    duration: tour.duration,
    location: tour.location,
    price: tour.price,
    pricing_unit: tour.pricing_unit ?? "",
    sort_order: tour.sort_order,
    ...(tour.zanzibar_pricing && canManagePricing ? { zanzibar_pricing: tour.zanzibar_pricing, catalogue_status: tour.catalogue_status } : {}),
    meeting_location: tour.meeting_location ?? "",
    important_information: tour.important_information ?? "",
    operator_verified: false,
    shared_available: tour.shared_available,
    shared_adult_price: tour.shared_adult_price ?? "",
    safari_private_price: tour.safari_private_price ?? "",
    shared_group_adult_price: tour.shared_group_adult_price ?? "",
    shared_child_price: tour.shared_child_price ?? "",
    shared_infant_price: tour.shared_infant_price ?? "",
    private_available: tour.private_available,
    private_1_2_price: tour.private_1_2_price ?? "",
    private_3_4_price: tour.private_3_4_price ?? "",
    private_5_6_price: tour.private_5_6_price ?? "",
    private_7_10_price: tour.private_7_10_price ?? "",
    private_child_supplement: tour.private_child_supplement ?? "",
    large_group_quote: tour.large_group_quote,
    currency: tour.currency,
    minimum_age: tour.minimum_age ?? "",
    difficulty: tour.difficulty ?? "",
    pickup_details: tour.pickup_details ?? "",
    departure_location: tour.departure_location ?? "",
    safari_type: tour.safari_type ?? "",
    meta_title: tour.meta_title ?? "",
    meta_description: tour.meta_description ?? "",
    cover_image: null,
    is_featured: tour.is_featured,
    is_popular: tour.is_popular,
    is_published: tour.is_published,
  });

  const deleteForm = useForm<{ deleteSafari?: string }>({});

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    transform(({ safari_private_price, ...fields }) => fields.experience_type === "safari"
      ? { ...fields, safari_private_price, pricing_unit: null }
      : fields.zanzibar_pricing?.pickup_zones?.length === 0
        ? { ...fields, zanzibar_pricing: { ...fields.zanzibar_pricing, pickup_zones: null } }
        : fields);
    post(`/admin/tours/${tour.slug}`, { forceFormData: true, preserveScroll: true });
  }

  function deleteSafari() {
    if (window.confirm(`Permanently delete “${tour.title}”? This cannot be undone.`)) {
      deleteForm.delete(`/admin/tours/${tour.slug}`, { preserveScroll: true });
    }
  }

  const isSafari = tour.experience_type === "safari";
  const editsSafariPricing = data.experience_type === "safari";
  const isZanzibar = data.experience_type === "zanzibar_tour" || data.experience_type === "water_sport";

  return (
    <AdminLayout title={`Edit ${tour.title}`}>
      <Link href={`/admin/tours?type=${isSafari ? "safari" : "tour"}`} className="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--ocean)]"><ArrowLeft className="h-4 w-4" /> All {isSafari ? "safaris" : "tours"}</Link>
      <div className="mt-4 flex flex-wrap items-end justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:p-6">
        <div>
          <p className="text-xs font-bold uppercase tracking-[0.18em] text-[var(--turquoise)]">Content editor</p>
          <h1 className="mt-1 font-display text-3xl font-bold md:text-4xl">{tour.title}</h1>
          <p className="mt-1 text-sm text-slate-500">Update {isSafari ? "safari" : "tour"} information, pricing, visibility and media.</p>
        </div>
        <a href={`/${isSafari ? "safaris" : "tours"}/${tour.slug}`} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm">
          Preview page <ExternalLink className="h-4 w-4" />
        </a>
      </div>

      <form onSubmit={submit} className="mt-6 grid gap-6">
        <section className="grid gap-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:p-7">
          <div className="grid gap-5 md:grid-cols-2">
            <Field label="Title" error={errors.title}><input value={data.title} onChange={(e) => setData("title", e.target.value)} className={input} /></Field>
            <Field label="Slug" error={errors.slug}><input value={data.slug} onChange={(e) => setData("slug", e.target.value)} className={input} /></Field>
            <Field label="Category" error={errors.tour_category_id}>
              <select value={data.tour_category_id} onChange={(e) => setData("tour_category_id", Number(e.target.value))} className={input}>
                {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
              </select>
            </Field>
            <Field label="Experience type" error={errors.experience_type}>
              <select value={data.experience_type} onChange={(e) => setData("experience_type", e.target.value)} className={input}>
                <option value="zanzibar_tour">Zanzibar tour</option><option value="water_sport">Water sport</option><option value="kilimanjaro">Kilimanjaro trek</option><option value="safari">Safari</option>
              </select>
            </Field>
          </div>
          <Field label="Short description" error={errors.excerpt}><textarea rows={3} value={data.excerpt} onChange={(e) => setData("excerpt", e.target.value)} className={input} /></Field>
          <Field label="Full description" error={errors.description}><textarea rows={6} value={data.description} onChange={(e) => setData("description", e.target.value)} className={input} /></Field>
        </section>

        <section className="grid gap-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:grid-cols-3 md:p-7">
          <Field label="Duration" error={errors.duration}><input value={data.duration} onChange={(e) => setData("duration", e.target.value)} className={input} /></Field>
          <Field label="Location" error={errors.location}><input value={data.location} onChange={(e) => setData("location", e.target.value)} className={input} /></Field>
          <Field label="Currency" error={errors.currency}>
            <select value={data.currency} onChange={(e) => setData("currency", e.target.value)} className={input}><option>USD</option><option>TZS</option><option>EUR</option></select>
          </Field>
          <Field label="Minimum age" error={errors.minimum_age}><input type="number" min="0" value={data.minimum_age} onChange={(e) => setData("minimum_age", e.target.value ? Number(e.target.value) : "")} className={input} /></Field>
          <Field label="Difficulty" error={errors.difficulty}>
            <select value={data.difficulty} onChange={(e) => setData("difficulty", e.target.value)} className={input}><option value="">Not applicable</option><option>Easy</option><option>Moderate</option><option>Advanced</option><option>Varies</option></select>
          </Field>
          {isSafari && <>
            <Field label="Departure location" error={errors.departure_location}><input maxLength={160} value={data.departure_location} onChange={(e) => setData("departure_location", e.target.value)} className={input} /></Field>
            <Field label="Safari type" error={errors.safari_type}><input maxLength={120} value={data.safari_type} onChange={(e) => setData("safari_type", e.target.value)} className={input} /></Field>
          </>}
          {isZanzibar && <>
            <Field label="Meeting location" error={errors.meeting_location}><input maxLength={255} value={data.meeting_location} onChange={(e) => setData("meeting_location", e.target.value)} className={input} /></Field>
            {!tour.zanzibar_pricing && <Field label="Pricing unit" error={errors.pricing_unit}><select value={data.pricing_unit} onChange={(e) => setData("pricing_unit", e.target.value)} className={input}><option value="">Existing booking prices</option><option value="person">Per person</option><option value="quad">Per quad</option><option value="group">Per group</option></select></Field>}
            {data.pricing_unit && !tour.zanzibar_pricing && <PriceField label="Starting price" value={data.price} error={errors.price} onChange={(value) => setData("price", Number(value))} />}
            <div className="md:col-span-3"><Field label="Important information" error={errors.important_information}><textarea maxLength={3000} rows={3} value={data.important_information} onChange={(e) => setData("important_information", e.target.value)} className={input} /></Field></div>
          </>}
          <div className="md:col-span-3"><Field label="Pickup details" error={errors.pickup_details}><textarea rows={3} value={data.pickup_details} onChange={(e) => setData("pickup_details", e.target.value)} className={input} /></Field></div>
        </section>

        {isZanzibar && canManagePricing && !data.zanzibar_pricing && <button type="button" className="justify-self-start rounded-xl border px-4 py-2 font-semibold" onClick={() => setData({ ...data,
          zanzibar_pricing: { adult_age: 12, child_age: 3, shared: { model: "fixed", rate: data.price, infant_policy: "request" }, private: { model: "quote" } },
          catalogue_status: data.is_published ? "active" : "draft",
        })}>Configure Zanzibar quote pricing</button>}
        {isZanzibar && canManagePricing && data.zanzibar_pricing && <AdminZanzibarPricing policy={data.zanzibar_pricing} set={(policy) => setData("zanzibar_pricing", policy)} areas={transferAreas} errors={errors} />}
        {isZanzibar && canManagePricing && data.zanzibar_pricing && <section className="grid gap-4 rounded-3xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
          <Field label="Catalogue status" error={errors.catalogue_status}><select value={data.catalogue_status} onChange={(e) => {
            setData({ ...data, catalogue_status: e.target.value, is_published: e.target.value === "active", operator_verified: !!data.zanzibar_pricing?.supplier_verified });
          }} className={input}><option value="draft">Draft</option><option value="active">Active</option><option value="archived">Archived</option></select></Field>
          <Field label="Recommended display order" error={errors.sort_order}><input type="number" min={0} max={99999} value={data.sort_order} onChange={(e) => setData("sort_order", Number(e.target.value))} className={input} /></Field>
        </section>}
        {editsSafariPricing && <section className="grid gap-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:p-7">
          <h2 className="font-display text-2xl font-bold text-[var(--ocean)]">Safari prices</h2>
          <p className="text-sm text-slate-600">Enter a rate for each option you offer. Leave the other blank. If both are blank, guests can request a custom quote.</p>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label={`Shared price per person (${data.currency})`} error={errors.shared_adult_price}>
              <input type="number" inputMode="decimal" min="0.01" max="1999999.99" step="0.01" value={data.shared_adult_price} onChange={(e) => setData("shared_adult_price", e.target.value === "" ? "" : e.target.valueAsNumber)} className={input} />
            </Field>
            <Field label={`Private price per person (${data.currency})`} error={errors.safari_private_price}>
              <input type="number" inputMode="decimal" min="0.01" max="1999999.99" step="0.01" value={data.safari_private_price} onChange={(e) => setData("safari_private_price", e.target.value === "" ? "" : e.target.valueAsNumber)} className={input} />
            </Field>
          </div>
        </section>}
        {!editsSafariPricing && (!isZanzibar || !data.pricing_unit) && <section className="grid gap-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:p-7">
          <div><p className="text-xs font-bold uppercase tracking-[0.18em] text-[var(--turquoise)]">Booking form pricing</p><h2 className="mt-1 font-display text-2xl font-bold">How guests can book this tour</h2><p className="mt-1 text-sm text-slate-500">These options use the same wording travellers see in the booking form. Enable only the choices you actually offer.</p></div>
          <div className="rounded-2xl border border-sky-200 bg-sky-50 p-4"><p className="text-[10px] font-bold uppercase tracking-wider text-sky-700">Customer view</p><div className="mt-2 flex flex-wrap gap-2">{data.shared_available && <span className="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-[var(--ocean)] shadow-sm">Join a group{data.shared_adult_price !== "" ? ` · from ${data.currency} ${data.shared_adult_price} / adult` : " · custom quote"}</span>}{data.private_available && <span className="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-[var(--ocean)] shadow-sm">Only my group · group price</span>}{!data.shared_available && !data.private_available && <span className="text-xs font-semibold text-rose-700">Enable at least one booking option.</span>}</div><p className="mt-2 text-[11px] text-sky-800">If only one option is enabled, customers will not be asked to choose—it is selected automatically.</p></div>
          <div className="rounded-2xl border border-slate-200 p-5">
            <label className="flex items-center justify-between gap-4"><span><strong className="block">Join a group</strong><span className="text-xs text-slate-500">Customer joins other travellers · prices are per person</span></span><input type="checkbox" checked={data.shared_available} onChange={(e) => setData("shared_available", e.target.checked)} className="h-5 w-5" /></label>
            {data.shared_available && <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <PriceField label="Adult price (1–5)" value={data.shared_adult_price} error={errors.shared_adult_price} onChange={(value) => setData("shared_adult_price", value)} />
              <PriceField label="Adult group price (6+)" value={data.shared_group_adult_price} error={errors.shared_group_adult_price} onChange={(value) => setData("shared_group_adult_price", value)} />
              <PriceField label="Child price (4–11)" value={data.shared_child_price} error={errors.shared_child_price} onChange={(value) => setData("shared_child_price", value)} />
              <PriceField label="Infant price (0–3)" value={data.shared_infant_price} error={errors.shared_infant_price} onChange={(value) => setData("shared_infant_price", value)} />
            </div>}
          </div>
          <div className="rounded-2xl border border-slate-200 p-5">
            <label className="flex items-center justify-between gap-4"><span><strong className="block">Only my group</strong><span className="text-xs text-slate-500">Private experience · enter the total price for each group size</span></span><input type="checkbox" checked={data.private_available} onChange={(e) => setData("private_available", e.target.checked)} className="h-5 w-5" /></label>
            {data.private_available && <><div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <PriceField label="1–2 guests" value={data.private_1_2_price} error={errors.private_1_2_price} onChange={(value) => setData("private_1_2_price", value)} />
              <PriceField label="3–4 guests" value={data.private_3_4_price} error={errors.private_3_4_price} onChange={(value) => setData("private_3_4_price", value)} />
              <PriceField label="5–6 guests" value={data.private_5_6_price} error={errors.private_5_6_price} onChange={(value) => setData("private_5_6_price", value)} />
              <PriceField label="7–10 guests" value={data.private_7_10_price} error={errors.private_7_10_price} onChange={(value) => setData("private_7_10_price", value)} />
            </div><div className="mt-4 grid items-end gap-4 sm:grid-cols-2"><div><PriceField label="Additional child fee (optional)" value={data.private_child_supplement} error={errors.private_child_supplement} onChange={(value) => setData("private_child_supplement", value)} /><p className="mt-1 text-[11px] leading-4 text-slate-500">Use only for a separate child entry, flight or meal fee. Children are already counted in the group tier.</p></div><label className="flex min-h-12 items-center gap-2 rounded-xl bg-slate-50 px-4 text-sm font-semibold"><input type="checkbox" checked={data.large_group_quote} onChange={(e) => setData("large_group_quote", e.target.checked)} /> Request quote for more than 10 guests</label></div></>}
          </div>
        </section>}

        <section className="grid gap-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:p-7">
          {isZanzibar && !tour.zanzibar_pricing && data.pricing_unit && data.is_published && !tour.is_published && <Field label="I verified admissions, inclusions and operator requirements before publication" error={errors.operator_verified}><input type="checkbox" checked={data.operator_verified} onChange={(e) => setData("operator_verified", e.target.checked)} /></Field>}
          {tour.cover_image_path && <img src={tour.cover_image_path} alt="" className="aspect-video max-w-md rounded-xl object-cover" />}
          <Field label="Replace cover image" error={errors.cover_image}><input type="file" accept="image/jpeg,image/png,image/webp" onChange={async (e) => { const file = e.target.files?.[0] ?? null; if (!file) { setData("cover_image", null); return; } setPreparingImage(true); try { setData("cover_image", await compressImageForUpload(file)); } catch { showImageCompressionError(); setData("cover_image", null); e.target.value = ""; } finally { setPreparingImage(false); } }} className={input} />{preparingImage && <span role="status" className="text-xs text-slate-500">Compressing image…</span>}</Field>
          <div className="flex flex-wrap gap-5">
            {[
              ["is_published", "Published"],
              ["is_popular", "Popular"],
              ["is_featured", isSafari ? "Show in Safari Ideas" : "Featured"],
            ].filter(([key]) => key !== "is_published" || !tour.zanzibar_pricing).map(([key, label]) => (
              <label key={key} className="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" checked={data[key as "is_published" | "is_popular" | "is_featured"]} onChange={(e) => setData(key as "is_published" | "is_popular" | "is_featured", e.target.checked)} />
                {label}
              </label>
            ))}
          </div>
        </section>

        <section className="grid gap-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-[var(--shadow-card)] md:p-7">
          <Field label="SEO title" error={errors.meta_title}><input value={data.meta_title} onChange={(e) => setData("meta_title", e.target.value)} className={input} /></Field>
          <Field label="SEO description" error={errors.meta_description}><textarea rows={3} value={data.meta_description} onChange={(e) => setData("meta_description", e.target.value)} className={input} /></Field>
        </section>

        <div className="sticky bottom-4 z-20 flex items-center justify-between gap-4 rounded-3xl border border-cyan-100 bg-white/95 p-3 shadow-xl backdrop-blur">
          <p className="hidden pl-2 text-xs text-slate-500 sm:block">Save before editing structured content or gallery below.</p>
          <button disabled={processing || preparingImage} className="ml-auto inline-flex items-center gap-2 rounded-xl bg-[var(--ocean)] px-6 py-3 font-bold text-white disabled:opacity-60">
            <Save className="h-4 w-4" /> {preparingImage ? "Compressing image…" : processing ? "Saving…" : "Save changes"}
          </button>
        </div>
      </form>

      <div className="my-10 h-px bg-slate-200" />
      <AdminTourContentEditor
        tourSlug={tour.slug}
        highlights={tour.highlights}
        included={tour.included}
        notIncluded={tour.not_included}
        itinerary={tour.itinerary}
        faqs={tour.faqs}
      />

      <div className="my-10 h-px bg-slate-200" />
      <AdminTourGalleryEditor tourSlug={tour.slug} images={tour.images} />

      {isSafari && (
        <section className="mt-10 rounded-3xl border border-red-200 bg-white p-5 md:p-7">
          <h2 className="font-display text-xl font-bold">Delete Safari</h2>
          <p className="mt-2 text-sm text-slate-600">
            {hasBookingHistory
              ? "This safari has booking history. To hide it from the website, clear Published and save your changes."
              : "Permanently remove this safari from the catalogue."}
          </p>
          {deleteForm.errors.deleteSafari && (
            <p role="alert" className="mt-2 text-sm text-red-700">{deleteForm.errors.deleteSafari}</p>
          )}
          <button
            type="button"
            onClick={deleteSafari}
            disabled={hasBookingHistory || processing || deleteForm.processing}
            className="mt-4 inline-flex items-center gap-2 rounded-xl bg-red-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-800 disabled:opacity-50"
          >
            <Trash2 className="h-4 w-4" /> {deleteForm.processing ? "Deleting…" : "Delete Safari"}
          </button>
        </section>
      )}
    </AdminLayout>
  );
}

const input = "w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[var(--turquoise)]";
function PriceField({ label, value, error, onChange }: { label: string; value: number | ""; error?: string; onChange: (value: number | "") => void }) { return <Field label={label} error={error}><div className="relative"><span className="absolute inset-y-0 left-4 grid place-items-center text-xs font-bold text-slate-400">{`$`}</span><input type="number" min="0" step="0.01" value={value} onChange={(e) => onChange(e.target.value === "" ? "" : Number(e.target.value))} className={`${input} pl-8`} /></div></Field>; }

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
  return <label className="grid gap-1.5"><span className="text-xs font-bold uppercase tracking-wider text-slate-600">{label}</span>{children}{error && <span className="text-xs text-red-600">{error}</span>}</label>;
}
