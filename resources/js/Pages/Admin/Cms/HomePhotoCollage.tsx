import { type FormEvent, useEffect, useState } from "react";
import { useForm } from "@inertiajs/react";
import { ArrowDown, ArrowUp, ImagePlus, Star } from "lucide-react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminPageHeader } from "@/Components/AdminUi";
import { compressImageForUpload, showImageCompressionError } from "@/lib/compressImageForUpload";

type Photo = {
  id: number;
  title: string;
  tour_id: number | null;
  originalTour: string | null;
  imagePath: string | null;
  is_active: boolean;
};

type EditablePhoto = Photo & { image: File | null };
type TourOption = { id: number; title: string; isSafari: boolean };
type Props = { photos: Photo[]; tours: TourOption[] };

const field = "grid gap-1.5 text-sm font-semibold text-slate-700";
const input = "min-w-0 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base font-normal";
const action = "inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-[var(--ocean)] disabled:opacity-40";

function editable(photos: Photo[]): EditablePhoto[] {
  return photos.map((photo) => ({ ...photo, image: null }));
}

export default function HomePhotoCollage({ photos, tours }: Props) {
  const form = useForm({ photos: editable(photos) });
  const [uploadError, setUploadError] = useState("");
  const [preparingImage, setPreparingImage] = useState(false);
  const errors = form.errors as Record<string, string | undefined>;
  const hasPublishedTour = (photo: Photo) => photo.tour_id === null ? Boolean(photo.originalTour) : tours.some(({ id }) => id === photo.tour_id);
  const featured = form.data.photos.find((photo) => photo.is_active && hasPublishedTour(photo));
  const tourOptions = tours.map((tour) => <option key={tour.id} value={tour.id}>{tour.title}{tour.isSafari ? " · Safari" : ""}</option>);

  function update(id: number, values: Partial<EditablePhoto>) {
    form.setData("photos", form.data.photos.map((photo) => photo.id === id ? { ...photo, ...values } : photo));
  }

  function move(from: number, to: number) {
    const ordered = [...form.data.photos];
    const [photo] = ordered.splice(from, 1);
    ordered.splice(to, 0, photo);
    form.setData("photos", ordered);
  }

  function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const uploadSize = form.data.photos.reduce((bytes, photo) => bytes + (photo.image?.size ?? 0), 0);
    if (uploadSize > 6 * 1024 * 1024) {
      setUploadError("Save the photo replacements in smaller batches. Each save can upload up to 6 MB.");
      return;
    }
    setUploadError("");
    form.transform(({ photos: items }) => ({
      photos: items.map(({ id, title, tour_id, is_active, image }) => ({ id, title, tour_id, is_active, image })),
    }));
    form.post("/admin/cms/home/photos", {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: (page) => {
        const saved = { photos: editable(page.props.photos as Photo[]) };
        form.setData(saved);
        form.setDefaults(saved);
      },
    });
  }

  return (
    <AdminLayout title="Photo Collage">
      <AdminPageHeader eyebrow="Homepage" title="Photo Collage" description="Manage the five homepage photos. The first visible photo with a published tour is featured."
        actions={<a href="/" target="_blank" rel="noopener noreferrer" className={action}>View homepage</a>} />
      <form onSubmit={save} className="mt-6 grid gap-4">
        {form.data.photos.map((photo, index) => {
          const error = (name: string) => errors[`photos.${index}.${name}`];
          const missingTour = photo.tour_id !== null && !tours.some(({ id }) => id === photo.tour_id);
          return (
            <section key={photo.id} aria-label={photo.title} className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[10rem_minmax(0,1fr)] sm:p-5">
              <PhotoPreview photo={photo} />
              <div className="grid gap-3">
                <div className="grid gap-3 lg:grid-cols-2">
                  <label className={field}>Photo label
                    <input required maxLength={70} value={photo.title} onChange={(event) => update(photo.id, { title: event.target.value })} className={input} />
                    {error("title") && <span role="alert" className="text-rose-700">{error("title")}</span>}
                  </label>
                  <label className={field}>Linked tour or safari
                    <select value={photo.tour_id ?? ""} onChange={(event) => update(photo.id, { tour_id: event.target.value ? Number(event.target.value) : null })} className={input}>
                      <option value="">{photo.originalTour ? `Original tour · ${photo.originalTour}` : "Choose a published tour"}</option>
                      {missingTour && <option value={photo.tour_id ?? ""}>Current tour is unpublished</option>}
                      {tourOptions}
                    </select>
                    {error("tour_id") && <span role="alert" className="text-rose-700">{error("tour_id")}</span>}
                  </label>
                </div>
                <label className={field}>Replace photo
                  <input key={photo.imagePath ?? "original"} type="file" accept="image/jpeg,image/png,image/webp"
                    onChange={async (event) => { const file = event.target.files?.[0] ?? null; setUploadError(""); if (!file) { update(photo.id, { image: null }); return; } setPreparingImage(true); try { update(photo.id, { image: await compressImageForUpload(file, 1_000_000) }); } catch { showImageCompressionError(); event.target.value = ""; } finally { setPreparingImage(false); } }} className={input} />
                  {preparingImage && <span role="status" className="text-xs text-slate-500">Compressing image…</span>}
                  {error("image") && <span role="alert" className="text-rose-700">{error("image")}</span>}
                </label>
                <div className="flex flex-wrap items-center gap-2">
                  <label className="inline-flex min-h-10 items-center gap-2 pr-2 text-sm font-semibold">
                    <input type="checkbox" checked={photo.is_active} onChange={(event) => update(photo.id, { is_active: event.target.checked })} /> Show on homepage
                  </label>
                  <button type="button" className={action} disabled={index === 0} aria-label={`Move ${photo.title} up`} onClick={() => move(index, index - 1)}><ArrowUp size={15} aria-hidden="true" /></button>
                  <button type="button" className={action} disabled={index === form.data.photos.length - 1} aria-label={`Move ${photo.title} down`} onClick={() => move(index, index + 1)}><ArrowDown size={15} aria-hidden="true" /></button>
                  {featured?.id === photo.id
                    ? <span className="inline-flex items-center gap-1 text-sm font-semibold text-[var(--accent)]"><Star size={15} aria-hidden="true" /> Featured position</span>
                    : <button type="button" disabled={!photo.is_active || !hasPublishedTour(photo)} className={action} onClick={() => move(index, 0)}><Star size={15} aria-hidden="true" /> Make featured</button>}
                  {photo.is_active && !hasPublishedTour(photo) && <span className="text-sm text-amber-800">Choose a published tour to display this photo.</span>}
                </div>
              </div>
            </section>
          );
        })}
        {(uploadError || errors.photos) && <p role="alert" className="text-sm font-semibold text-rose-700">{uploadError || errors.photos}</p>}
        <div className="sticky bottom-4 flex flex-wrap items-center justify-end gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
          {form.recentlySuccessful && <p role="status" className="text-sm font-semibold text-emerald-800">Collage saved.</p>}
          <button type="submit" disabled={form.processing || preparingImage || !form.isDirty} className="min-h-11 rounded-xl bg-[var(--ocean)] px-5 py-2.5 font-bold text-white disabled:opacity-50">
            {preparingImage ? "Compressing image…" : form.processing ? "Saving…" : "Save collage"}
          </button>
        </div>
      </form>
    </AdminLayout>
  );
}

function PhotoPreview({ photo }: { photo: EditablePhoto }) {
  const [preview, setPreview] = useState<string | null>(null);
  useEffect(() => {
    const url = photo.image ? URL.createObjectURL(photo.image) : null;
    setPreview(url);
    return () => { if (url) URL.revokeObjectURL(url); };
  }, [photo.image]);

  const source = preview ?? photo.imagePath;
  return <div className="grid aspect-video place-items-center overflow-hidden rounded-xl bg-slate-100 sm:aspect-square">
    {source ? <img src={source} alt="" className="h-full w-full object-cover" /> : <ImagePlus size={26} aria-hidden="true" className="text-slate-500" />}
  </div>;
}
