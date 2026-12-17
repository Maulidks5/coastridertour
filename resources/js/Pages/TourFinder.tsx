import { Head, Link } from "@inertiajs/react";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { SafariPackageCard } from "@/Components/SafariPackageCard";
import { TourCard } from "@/Components/TourCard";
import { TripSearch } from "@/Components/TripSearch";
import type { TourCardData } from "@/types/tour";

type Props = {
  search: string;
  tours: {
    data: TourCardData[];
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
  };
};

export default function TourFinder({ search, tours }: Props) {
  return (
    <>
      <Head title="Find a Trip | Coast Rider"><meta head-key="robots" name="robots" content="noindex,follow" /></Head>
      <Navbar />
      <main className="min-h-[65vh] bg-slate-50">
        <header className="bg-[var(--ocean)] px-4 py-8 text-white sm:py-12">
          <div className="mx-auto max-w-7xl sm:px-2 lg:px-4">
            <Link href="/" className="text-sm font-semibold underline underline-offset-4">Back to home</Link>
            <h1 className="mb-5 mt-3 font-display text-3xl font-extrabold sm:text-5xl">Find a trip</h1>
            <div className="max-w-2xl"><TripSearch query={search} /></div>
          </div>
        </header>
        <section aria-labelledby="trip-results" className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
          <h2 id="trip-results" className="mb-5 break-words font-display text-xl font-bold text-[var(--ocean)]">
            {search ? `${tours.total} ${tours.total === 1 ? "result" : "results"} for “${search}”` : "Zanzibar tours and Tanzania safaris"}
          </h2>
          {tours.data.length > 0 ? <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {tours.data.map((tour) => tour.experienceType === "safari" || tour.pricingUnit
              ? <SafariPackageCard key={tour.slug} tour={tour} heading="h3" />
              : <TourCard key={tour.slug} tour={tour} />)}
          </div> : <p className="rounded-xl bg-white p-5 text-slate-700">Try another tour name or destination, or <Link href="/tour-finder" className="font-semibold underline">browse all trips</Link>.</p>}
          {(tours.prev_page_url || tours.next_page_url) && <nav aria-label="Search pages" className="mt-6 flex flex-wrap gap-4">
            {tours.prev_page_url && <Link href={tours.prev_page_url} className="font-semibold text-[var(--ocean)] underline">Previous page</Link>}
            {tours.next_page_url && <Link href={tours.next_page_url} className="font-semibold text-[var(--ocean)] underline">Next page</Link>}
          </nav>}
        </section>
      </main>
      <Footer />
    </>
  );
}
