import { TripSearch } from "@/Components/TripSearch";
import { BusFront, Compass, MapPinned, TentTree } from "lucide-react";

export type HeroImage = {
  image: string;
  imageAlt: string;
  imagePosition: string;
};

const dhowHero = "/images/experiences/coast-rider-home-hero/dhow-sunset";

const defaultHero: HeroImage = {
  image: `${dhowHero}-1672.webp`,
  imageAlt: "Traditional dhow sailing at sunset off Zanzibar",
  imagePosition: "center",
};

const imagePositions: Record<string, string> = {
  left: "object-left",
  right: "object-right",
  top: "object-top",
  bottom: "object-bottom",
  center: "object-center",
};

export function HeroSection({ hero }: { hero: HeroImage | null }) {
  const { image, imageAlt, imagePosition } = hero ?? defaultHero;
  const highlights = [
    { label: "Zanzibar Tours", icon: Compass },
    { label: "Tanzania Safaris", icon: TentTree },
    { label: "Private Transfers", icon: BusFront },
    { label: "Trip Planning Support", icon: MapPinned },
  ];

  return (
    <section aria-labelledby="home-heading" className="relative isolate z-10 min-h-[34rem] overflow-visible bg-[var(--ocean)] text-white sm:min-h-[38rem] lg:min-h-[min(72vh,50rem)]">
      <img
        src={image}
        srcSet={image === defaultHero.image ? `${dhowHero}-640.webp 640w, ${dhowHero}-1280.webp 1280w, ${image} 1672w` : undefined}
        sizes="100vw"
        alt={imageAlt}
        fetchPriority="high"
        className={`absolute inset-0 -z-20 h-full w-full object-cover ${imagePositions[imagePosition] ?? "object-center"}`}
      />
      <div aria-hidden="true" className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-b from-[#061a35]/10 via-[#061a35]/10 to-[#061a35]/60" />
      <h1 id="home-heading" className="sr-only">Zanzibar Tours &amp; Tanzania Safaris</h1>
      <div className="mx-auto flex min-h-[34rem] max-w-7xl flex-col justify-end gap-5 px-4 pb-6 pt-24 sm:min-h-[38rem] sm:px-6 sm:pb-8 lg:min-h-[min(72vh,50rem)] lg:gap-7 lg:px-8 lg:pb-10">
        <div className="mx-auto w-full max-w-5xl"><TripSearch live hero /></div>
        <ul aria-label="Coast Rider services" className="mx-auto flex w-full max-w-5xl flex-wrap items-center justify-center gap-y-3 rounded-2xl border border-white/25 bg-[#09263c]/75 px-3 py-4 shadow-lg backdrop-blur-md sm:gap-y-0 sm:rounded-full sm:px-5 lg:px-8">
          {highlights.map(({ label, icon: Icon }, index) => (
            <li key={label} className={`flex min-h-7 flex-1 basis-1/2 items-center justify-center gap-2 px-2 text-center text-[11px] font-semibold leading-tight text-white sm:basis-1/4 sm:text-xs lg:gap-3 lg:px-4 lg:text-sm ${index > 0 ? "sm:border-l sm:border-white/30" : ""}`}>
              <Icon size={16} className="shrink-0 text-[var(--gold)]" aria-hidden="true" />
              <span>{label}</span>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
