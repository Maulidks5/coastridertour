import { type KeyboardEvent, useRef, useState } from "react";
import { ChevronLeft, ChevronRight, Images, X } from "lucide-react";

export function zanzibarPhotoSources(path: string) {
  return path.startsWith("/images/tours/zanzibar-catalogue/") && path.endsWith("-1280.webp")
    ? `${path.replace("-1280.webp", "-640.webp")} 640w, ${path} 1280w`
    : undefined;
}

type Photo = { path: string; alt: string };

export function SafariGallery({ photos, label = "Safari" }: { photos: Photo[]; label?: string }) {
  const [index, setIndex] = useState(0);
  const dialog = useRef<HTMLDialogElement>(null);
  const active = photos[index] ?? photos[0];
  const hasMore = photos.length > 1;

  function openImage(next: number) {
    setIndex(next);
    dialog.current?.showModal();
  }

  function move(delta: number) {
    setIndex((current) => (current + delta + photos.length) % photos.length);
  }

  function handleKeys(event: KeyboardEvent<HTMLDialogElement>) {
    if (hasMore && (event.key === "ArrowLeft" || event.key === "ArrowRight")) {
      event.preventDefault();
      move(event.key === "ArrowLeft" ? -1 : 1);
    }
  }

  return (
    <section aria-label={`${label} photos`}>
      <div className={`grid gap-2 overflow-hidden rounded-2xl ${hasMore ? "sm:grid-cols-[2fr_1fr]" : ""}`}>
        <button type="button" onClick={() => openImage(0)} aria-label={`Open photo gallery, ${photos.length} photos`}
          className="relative aspect-[16/10] w-full overflow-hidden bg-slate-100 sm:aspect-[16/9]">
          <img src={photos[0].path} srcSet={zanzibarPhotoSources(photos[0].path)} sizes="(max-width: 639px) 100vw, 800px" alt={photos[0].alt} fetchPriority="high" className="h-full w-full object-cover" />
          <span className="absolute bottom-3 right-3 flex items-center gap-2 rounded-lg bg-[var(--ocean)] px-3 py-2 text-sm font-semibold text-white">
            <Images size={16} aria-hidden="true" /> {hasMore ? `View all ${photos.length} photos` : "View photo"}
          </span>
        </button>
        {hasMore && <div className={`grid min-h-0 grid-cols-2 gap-2 sm:grid-cols-1 ${photos.length > 2 ? "sm:grid-rows-2" : ""}`}>
          {photos.slice(1, 3).map((photo, offset) => (
            <button key={photo.path} type="button" onClick={() => openImage(offset + 1)} aria-label={`Open photo ${offset + 2}: ${photo.alt}`}
              className="relative aspect-[2/1] overflow-hidden bg-slate-100 sm:aspect-auto">
              <img src={photo.path} srcSet={zanzibarPhotoSources(photo.path)} sizes="(max-width: 639px) 50vw, 400px" alt={photo.alt} loading="lazy" decoding="async" className="absolute inset-0 h-full w-full object-cover" />
            </button>
          ))}
        </div>}
      </div>
      <dialog ref={dialog} aria-label={`${label} photo gallery`} onKeyDown={handleKeys} className="fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none bg-[#071a34] p-0 text-white">
        <div className="grid h-full grid-rows-[auto_minmax(0,1fr)_auto] gap-2 p-3 sm:p-5">
          <div className="flex items-center justify-between">
            <p aria-live="polite" aria-atomic="true" className="text-sm font-semibold">Photo {index + 1} of {photos.length}</p>
            <button type="button" autoFocus aria-label="Close gallery" onClick={() => dialog.current?.close()} className={control}><X size={24} aria-hidden="true" /></button>
          </div>
          <img src={active.path} alt={active.alt} loading="lazy" className="mx-auto h-full min-h-0 w-full object-contain" />
          <div className="flex items-center justify-between gap-3">
            {hasMore && <button type="button" aria-label="Previous photo" onClick={() => move(-1)} className={control}><ChevronLeft size={25} aria-hidden="true" /></button>}
            <p className="mx-auto text-center text-sm">{active.alt}</p>
            {hasMore && <button type="button" aria-label="Next photo" onClick={() => move(1)} className={control}><ChevronRight size={25} aria-hidden="true" /></button>}
          </div>
        </div>
      </dialog>
    </section>
  );
}

const control = "grid size-11 shrink-0 place-items-center rounded-full border border-white/50 hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white";
