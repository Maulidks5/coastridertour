import { useEffect, useState } from "react";
import { Link } from "@inertiajs/react";
import { ArrowLeft, ArrowRight, MapPin, MessageCircle } from "lucide-react";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";

export type HeroSlideData = {
  id: number;
  eyebrow: string | null;
  title: string;
  description: string | null;
  image: string;
  imageAlt: string;
  imagePosition: string;
  primaryLabel: string;
  primaryUrl: string;
  secondaryLabel: string | null;
  secondaryUrl: string | null;
};

export function HeroSection({ slides }: { slides: HeroSlideData[] }) {
  const site = useSiteConfig();
  const [active, setActive] = useState(0);
  const [paused, setPaused] = useState(false);

  useEffect(() => {
    if (slides.length < 2 || paused) return;
    const timer = window.setInterval(() => setActive((current) => (current + 1) % slides.length), 6000);
    return () => window.clearInterval(timer);
  }, [paused, slides.length]);

  if (!slides.length) return null;
  const slide = slides[active] ?? slides[0];
  const goTo = (index: number) => {
    setActive((index + slides.length) % slides.length);
    setPaused(true);
    window.setTimeout(() => setPaused(false), 9000);
  };

  return (
    <section
      className="relative isolate overflow-hidden bg-[var(--ocean)] text-white md:min-h-[76vh]"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      onFocusCapture={() => setPaused(true)}
      onBlurCapture={() => setPaused(false)}
      aria-roledescription="carousel"
      aria-label="Featured Coast Rider experiences"
    >
      <div className="mx-auto max-w-7xl md:flex md:min-h-[76vh] md:items-center md:px-6 md:py-24 lg:px-8">
        <div className="min-w-0 md:max-w-2xl">
          <div className="relative isolate flex min-h-[50vw] items-end px-4 py-4 sm:px-6 md:static md:isolation-auto md:min-h-0 md:p-0">
            <div className="absolute inset-0 -z-20 overflow-hidden">
              {slides.map((item, index) => (
                <img
                  key={item.id}
                  src={item.image}
                  alt={index === active ? item.imageAlt : ""}
                  aria-hidden={index !== active}
                  fetchPriority={index === 0 ? "high" : "auto"}
                  className={`absolute inset-0 h-full w-full object-cover transition duration-1000 motion-reduce:transition-none ${positionClass(item.imagePosition)} ${index === active ? "scale-100 opacity-100" : "scale-[1.03] opacity-0"}`}
                />
              ))}
            </div>
            <div className="absolute inset-0 -z-10 bg-gradient-to-t from-[var(--ocean)]/90 via-[var(--ocean)]/30 to-transparent md:bg-gradient-to-r md:via-[var(--ocean)]/60 md:to-[var(--ocean)]/15" />
            <div key={slide.id} className="min-w-0 animate-in fade-in slide-in-from-bottom-3 duration-700 motion-reduce:animate-none">
              <span className="inline-flex items-center gap-2 rounded-full border border-white/25 bg-black/15 px-4 py-2 text-xs font-bold uppercase tracking-[.18em] backdrop-blur-sm">
                <MapPin className="h-4 w-4 text-[var(--blue-on-dark)]" /> {slide.eyebrow || "Zanzibar · Tanzania"}
              </span>
              <h1 className="mt-3 max-w-2xl break-words font-display text-[clamp(1.75rem,6vw,2.5rem)] font-extrabold leading-[1.05] tracking-tight md:mt-5 md:text-5xl lg:text-6xl">{slide.title}</h1>
            </div>
          </div>
          <div className="px-4 pb-5 pt-1 sm:px-6 md:p-0">
            {slide.description && <p className="mt-3 max-w-xl text-base leading-6 text-white/85 sm:text-lg sm:leading-8 md:mt-5">{slide.description}</p>}
            <div className="mt-5 flex flex-wrap gap-2 md:mt-7 md:gap-3">
              <Link href={slide.primaryUrl || "/tours"} className="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-[var(--gold)] px-4 text-sm font-bold text-[var(--ocean)] md:px-7 md:text-base shadow-lg transition hover:-translate-y-0.5 hover:brightness-110">
                {slide.primaryLabel || "Explore"} <ArrowRight className="h-4 w-4" />
              </Link>
              <a href={getWhatsAppLink(`Hello Coast Rider Tour Company Limited, I would like to know more about ${slide.title}.`, site)} target="_blank" rel="noopener noreferrer" className="inline-flex min-h-12 items-center justify-center gap-2 rounded-full border border-white/35 bg-white/10 px-4 text-sm font-bold md:px-7 md:text-base text-white backdrop-blur-sm transition hover:bg-white hover:text-[var(--ocean)]">
                <MessageCircle className="h-4 w-4" /> {site.whatsappNumber ? "WhatsApp us" : "Contact us"}
              </a>
            </div>
          </div>
        </div>
      </div>

      {slides.length > 1 && <div className="relative z-10 mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 pb-5 sm:px-6 md:absolute md:inset-x-0 md:bottom-6 md:pb-0 lg:px-8">
        <div className="flex flex-wrap gap-1" role="group" aria-label="Choose featured experience">
          {slides.map((item, index) => <button key={item.id} type="button" onClick={() => goTo(index)} aria-label={`Show slide ${index + 1}: ${item.title}`} aria-current={index === active} className="grid h-11 w-8 place-items-center rounded-full sm:w-10"><span className={`h-2 rounded-full transition-all ${index === active ? "w-6 bg-[var(--gold)]" : "w-2 bg-white/55"}`} /></button>)}
        </div>
        <div className="flex gap-2">
          <button type="button" onClick={() => goTo(active - 1)} aria-label="Previous slide" className="grid h-11 w-11 place-items-center rounded-full border border-white/30 bg-black/15 backdrop-blur-sm transition hover:bg-white hover:text-[var(--ocean)]"><ArrowLeft className="h-4 w-4" /></button>
          <button type="button" onClick={() => goTo(active + 1)} aria-label="Next slide" className="grid h-11 w-11 place-items-center rounded-full border border-white/30 bg-black/15 backdrop-blur-sm transition hover:bg-white hover:text-[var(--ocean)]"><ArrowRight className="h-4 w-4" /></button>
        </div>
      </div>}
    </section>
  );
}

function positionClass(position: string) {
  return ({ left: "object-left", right: "object-right", top: "object-top", bottom: "object-bottom", center: "object-center" } as Record<string, string>)[position] ?? "object-center";
}
