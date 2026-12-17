import { Link } from "@inertiajs/react";
import { ArrowUpRight } from "lucide-react";

export type ExperiencePhoto = {
  id: number;
  label: string;
  image: string;
  href: string;
};

export function ExperienceCollage({ photos }: { photos: ExperiencePhoto[] }) {
  if (!photos.length) return null;

  return (
    <section aria-labelledby="experience-photos" className="overflow-hidden bg-[var(--sand)]">
      <div className="mx-auto grid max-w-7xl items-center gap-7 px-4 py-12 sm:px-6 sm:py-16 lg:min-h-[25rem] lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8 lg:px-8">
        <div className="max-w-sm">
          <p className="text-[10px] font-extrabold uppercase tracking-[.24em] text-[var(--accent)]">Coast Rider experiences</p>
          <h2 id="experience-photos" className="mt-2 font-display text-2xl font-extrabold leading-tight text-[var(--ocean)] sm:text-3xl">Explore by experience</h2>
          <p className="mt-2 max-w-xs text-sm leading-6 text-slate-600">Find your next island moment or safari adventure.</p>
          <span aria-hidden="true" className="mt-4 block h-1 w-12 rounded-full bg-[var(--accent)]" />
        </div>

        <ul className="-mx-4 flex snap-x snap-mandatory items-center gap-1 overflow-x-auto px-5 py-8 [scrollbar-width:thin] sm:-mx-6 sm:gap-2 sm:px-8 lg:mx-0 lg:justify-end lg:gap-0 lg:overflow-visible lg:px-0">
          {photos.map(({ id, label, href, image }, index) => (
            <li key={id} className={`flex h-48 w-36 shrink-0 snap-center items-center justify-center sm:h-56 sm:w-40 lg:h-64 lg:w-[calc((100%-1rem)/5)] ${index % 2 === 0 ? "-translate-y-3 lg:-translate-y-5" : "translate-y-3 lg:translate-y-5"}`}>
              <Link href={href} aria-label={`Explore ${label}`} className="group relative isolate grid size-28 rotate-45 overflow-hidden rounded-[1.25rem] bg-[var(--ocean)] text-white shadow-md ring-2 ring-white/80 transition duration-300 hover:z-10 hover:scale-105 hover:shadow-xl focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--accent)] sm:size-32 lg:size-[8.5rem]">
                <img src={image} alt="" loading="lazy" decoding="async" className="absolute inset-0 z-0 h-full w-full -rotate-45 scale-[1.42] object-cover transition-transform duration-500 group-hover:scale-[1.52]" />
                <span aria-hidden="true" className="absolute inset-0 z-10 -rotate-45 bg-gradient-to-t from-[#061a35]/90 via-[#061a35]/20 to-[#061a35]/5" />
                <span className="absolute left-1/2 top-1/2 z-20 w-[135%] -translate-x-1/2 -translate-y-1/2 -rotate-45 px-4 text-center text-[10px] font-bold leading-tight drop-shadow sm:text-xs">{label}</span>
                <ArrowUpRight size={13} className="absolute right-3 top-3 z-20 -rotate-45 text-[var(--accent)]" aria-hidden="true" />
              </Link>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
