import { FormEvent, useEffect, useState } from "react";
import { router, useForm } from "@inertiajs/react";
import { ImagePlus, Plus, Save } from "lucide-react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminPageHeader } from "@/Components/AdminUi";
import { compressImageForUpload, showImageCompressionError } from "@/lib/compressImageForUpload";

type Hero = {
  id: number; eyebrow: string; title: string; description: string; imagePath: string;
  imageAlt: string; imagePosition: string; primaryLabel: string; primaryUrl: string;
  secondaryLabel: string; secondaryUrl: string; sortOrder: number; isActive: boolean;
};

export default function HeroEditor({ slides }: { slides: Hero[] }) {
  const [selected, setSelected] = useState<number | "new">(slides[0]?.id ?? "new");
  const hero = selected === "new" ? undefined : slides.find((slide) => slide.id === selected) ?? slides[0];
  const nextOrder = Math.min(999, Math.max(0, ...slides.map((slide) => slide.sortOrder)) + 1);

  return (
    <AdminLayout title="Homepage hero">
      <AdminPageHeader eyebrow="Website appearance" title="Homepage hero images" description="The first active image by display order appears on the homepage with the main heading and links to Tours and Safaris." />
      <div className="my-6 flex flex-wrap items-end gap-3">
        {slides.length > 0 && <label className="grid min-w-0 gap-1.5 text-sm font-bold">
          Select slide
          <select value={hero?.id ?? ""} onChange={(event) => setSelected(Number(event.target.value))} className={input}>
            {selected === "new" && <option value="" disabled>New slide</option>}
            {slides.map((slide) => <option key={slide.id} value={slide.id}>{slide.sortOrder}. {slide.title}{slide.isActive ? "" : " (hidden)"}</option>)}
          </select>
        </label>}
        <button type="button" onClick={() => setSelected("new")} className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold">
          <Plus className="h-4 w-4" /> Add slide
        </button>
      </div>
      <Editor key={hero?.id ?? "new"} hero={hero} nextOrder={nextOrder} onCreated={(slideId) => setSelected(slideId)} onDeleted={() => setSelected(slides.find((slide) => slide.id !== hero?.id)?.id ?? "new")} />
    </AdminLayout>
  );
}

function Editor({ hero, nextOrder, onCreated, onDeleted }: { hero?: Hero; nextOrder: number; onCreated: (slideId: number) => void; onDeleted: () => void }) {
  const { data, setData, post, reset, processing, errors } = useForm({
    eyebrow: hero?.eyebrow ?? "",
    title: hero?.title ?? "",
    description: hero?.description ?? "",
    image_alt: hero?.imageAlt ?? "",
    image_position: hero?.imagePosition || "center",
    primary_label: hero?.primaryLabel || "Explore tours",
    primary_url: hero?.primaryUrl || "/tours",
    secondary_label: hero?.secondaryLabel ?? "",
    secondary_url: hero?.secondaryUrl ?? "",
    sort_order: hero?.sortOrder ?? nextOrder,
    is_active: hero?.isActive ?? true,
    image: null as File | null,
  });
  const [preview, setPreview] = useState<string | null>(null);
  const [preparingImage, setPreparingImage] = useState(false);
  const [fileInputKey, setFileInputKey] = useState(0);
  const [deleteError, setDeleteError] = useState("");
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    if (!data.image) return;
    const url = URL.createObjectURL(data.image);
    setPreview(url);
    return () => URL.revokeObjectURL(url);
  }, [data.image]);

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setDeleteError("");
    post(hero ? `/admin/cms/hero-slides/${hero.id}` : "/admin/cms/hero-slides", {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: (page) => {
        if (!hero) {
          const slideId = Number(new URL(page.url, window.location.origin).searchParams.get("slide"));
          if (slideId) onCreated(slideId);
          return;
        }
        reset("image");
        setPreview(null);
        setFileInputKey((value) => value + 1);
      },
    });
  }

  function removeSlide() {
    if (!hero || !window.confirm(`Remove "${hero.title}" from the slideshow?`)) return;
    router.delete(`/admin/cms/hero-slides/${hero.id}`, {
      preserveScroll: true,
      onStart: () => { setDeleting(true); setDeleteError(""); },
      onError: (problems) => setDeleteError(String(problems.hero ?? "Could not remove this slide.")),
      onSuccess: onDeleted,
      onFinish: () => setDeleting(false),
    });
  }

  return (
    <form onSubmit={submit} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div className="grid lg:grid-cols-[24rem_minmax(0,1fr)]">
        <label className="group relative min-h-72 cursor-pointer bg-slate-900">
          {(preview || hero) && <img src={preview ?? hero?.imagePath} alt={hero?.imageAlt || ""} className="absolute inset-0 h-full w-full object-cover opacity-80" />}
          <span className="absolute inset-0 grid place-items-center bg-slate-950/20 transition group-hover:bg-slate-950/40"><span className="inline-flex items-center gap-2 rounded-xl bg-black/55 px-4 py-2.5 text-xs font-bold text-white backdrop-blur"><ImagePlus className="h-4 w-4" />{data.image ? data.image.name : "Change hero image"}</span></span>
          <input key={fileInputKey} type="file" aria-label="Hero image" required={!hero} accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={async (event) => {
            const file = event.target.files?.[0] ?? null;
            if (!file) { setData("image", null); setPreview(null); return; }
            setPreparingImage(true);
            try { setData("image", await compressImageForUpload(file)); }
            catch { showImageCompressionError(); setData("image", null); event.target.value = ""; }
            finally { setPreparingImage(false); }
          }} />
        </label>

        <div className="grid gap-4 p-5 sm:p-7">
          <Field label="Location label" error={errors.eyebrow}><input value={data.eyebrow} onChange={(event) => setData("eyebrow", event.target.value)} className={input} placeholder="Zanzibar · Tanzania" /></Field>
          <Field label="Main headline" error={errors.title}><input required value={data.title} onChange={(event) => setData("title", event.target.value)} className={input} /></Field>
          <Field label="Introduction" error={errors.description}><textarea rows={3} value={data.description} onChange={(event) => setData("description", event.target.value)} className={input} /></Field>
          <div className="grid gap-4 md:grid-cols-2">
            <Field label="Main button text" error={errors.primary_label}><input required value={data.primary_label} onChange={(event) => setData("primary_label", event.target.value)} className={input} /></Field>
            <Field label="Main button link" error={errors.primary_url}><input required value={data.primary_url} onChange={(event) => setData("primary_url", event.target.value)} className={input} /></Field>
          </div>
          <div className="grid gap-4 md:grid-cols-2">
            <Field label="Image description (SEO)" error={errors.image_alt}><input value={data.image_alt} onChange={(event) => setData("image_alt", event.target.value)} className={input} /></Field>
            <Field label="Image focus" error={errors.image_position}><select value={data.image_position} onChange={(event) => setData("image_position", event.target.value)} className={input}><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option><option value="top">Top</option><option value="bottom">Bottom</option></select></Field>
          </div>
          <div className="grid items-end gap-4 md:grid-cols-2">
            <Field label="Display order" hint="Lower numbers appear first." error={errors.sort_order}><input required type="number" min={0} max={999} value={data.sort_order} onChange={(event) => setData("sort_order", event.target.valueAsNumber)} className={input} /></Field>
            <label className="flex min-h-11 items-center gap-2 text-sm font-bold"><input type="checkbox" checked={data.is_active} onChange={(event) => setData("is_active", event.target.checked)} /> Show on homepage</label>
          </div>
          {errors.is_active && <span role="alert" className="text-sm text-rose-700">{errors.is_active}</span>}
          {deleteError && <span role="alert" className="text-sm text-rose-700">{deleteError}</span>}
          {preparingImage && <span role="status" className="text-xs text-slate-600">Compressing image…</span>}
          {errors.image && <span className="text-xs text-rose-600">{errors.image}</span>}
        </div>
      </div>
      <div className="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-7">
        {hero && <button type="button" disabled={deleting || processing} onClick={removeSlide} className="rounded-xl px-4 py-2.5 text-sm font-bold text-rose-700 disabled:opacity-60">Remove slide</button>}
        <button disabled={processing || deleting || preparingImage} className="inline-flex shrink-0 items-center gap-2 rounded-xl bg-[var(--ocean)] px-5 py-2.5 text-xs font-bold text-white disabled:opacity-60"><Save className="h-4 w-4" />{preparingImage ? "Compressing image…" : processing ? "Saving…" : hero ? "Save slide" : "Create slide"}</button>
      </div>
    </form>
  );
}

const input = "w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[var(--turquoise)] focus:ring-2 focus:ring-[var(--turquoise)]/10";
function Field({ label, hint, error, children }: { label: string; hint?: string; error?: string; children: React.ReactNode }) {
  return <label className="grid gap-1.5"><span className="text-[10px] font-bold uppercase tracking-wider text-slate-500">{label}</span>{children}{hint && <span className="text-[11px] text-slate-400">{hint}</span>}{error && <span className="text-xs text-rose-600">{error}</span>}</label>;
}
