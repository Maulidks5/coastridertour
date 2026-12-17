import { Head, Link } from "@inertiajs/react";
import { Navbar } from "@/Components/Navbar";
import { Footer } from "@/Components/Footer";
import { SafariPackageCard, safariPriceDisclaimer } from "@/Components/SafariPackageCard";
import type { TourCardData } from "@/types/tour";

const hero = "/images/tours/serengeti-ngorongoro-safari/cover";

const filters = [
  { label: "All Safaris", departure: null, href: "/safaris" },
  { label: "From Zanzibar", departure: "Zanzibar", href: "/safaris?departure=Zanzibar" },
  { label: "From Arusha", departure: "Arusha", href: "/safaris?departure=Arusha" },
];

export default function SafariIndex({ tours, departure, title, description }: {
  tours: TourCardData[];
  departure: string | null;
  title: string;
  description: string;
}) {
  return (
    <>
      <Head title={`${title} | Coast Rider`}><meta head-key="description" name="description" content={description} /></Head>
      <Navbar />
      <main className="bg-slate-50">
        <header className="relative isolate overflow-hidden bg-[var(--ocean)] text-white">
          <img src={hero + ".webp"} srcSet={`${hero}-640.webp 640w, ${hero}-1280.webp 1280w, ${hero}.webp 1920w`} sizes="100vw" alt="" fetchPriority="high"
            className="pointer-events-none absolute inset-0 -z-20 h-full w-full object-cover object-[center_55%]" />
          <div className="absolute inset-0 -z-10 bg-gradient-to-r from-[#082754]/95 via-[#082754]/75 to-[#082754]/45" />
          <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 md:py-16 lg:px-8">
            <h1 className="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{title}</h1>
            <p className="mt-3 max-w-xl text-base text-white/85 sm:text-lg">{description}</p>
          </div>
        </header>
        <section aria-label="Safari packages" className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
          <nav aria-label="Filter by departure" className="mb-6 flex flex-wrap gap-2">
            {filters.map((filter) => <Link key={filter.href} href={filter.href} aria-current={departure === filter.departure ? "page" : undefined}
              className={`inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-bold ${departure === filter.departure ? "border-[var(--ocean)] bg-[var(--ocean)] text-white" : "border-slate-300 bg-white text-[var(--ocean)] hover:border-[var(--ocean)]"}`}>
              {filter.label}
            </Link>)}
          </nav>
          {tours.length ? (
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {tours.map((tour) => <SafariPackageCard key={tour.slug} tour={tour} />)}
            </div>
          ) : <p className="rounded-xl border border-slate-200 bg-white p-6">No safaris are currently listed for this departure.</p>}
          <p className="mt-6 text-sm text-slate-600">{safariPriceDisclaimer}</p>
        </section>
      </main>
      <Footer />
    </>
  );
}
