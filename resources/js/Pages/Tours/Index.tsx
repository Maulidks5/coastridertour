import { useEffect, useRef, useState, type FormEvent } from "react";
import { Head, Link, router } from "@inertiajs/react";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { SafariPackageCard } from "@/Components/SafariPackageCard";
import { TourCard } from "@/Components/TourCard";
import { WhatsAppFloatingButton } from "@/Components/WhatsAppFloatingButton";
import type { TourCardData } from "@/types/tour";

type Props = {
    tours: {
        data: TourCardData[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    categories: { name: string; slug: string }[];
    filters: { q: string; category: string | null; type: string | null; sort: string };
    pageTitle: string;
    pageDescription: string;
};

export default function ToursIndex({ tours, categories, filters, pageTitle, pageDescription }: Props) {
    const categoryOptions = [{ name: "All Tours", slug: "" }, ...categories];

    const [query, setQuery] = useState(filters.q);
    const [searching, setSearching] = useState(false);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const pendingVisit = useRef<{ cancel: () => void } | null>(null);

    useEffect(() => {
        setQuery(filters.q);
    }, [filters.q]);

    useEffect(() => () => {
        if (timer.current !== null) clearTimeout(timer.current);
        pendingVisit.current?.cancel();
    }, []);

    function filterUrl(slug: string, term: string, sort: string) {
        const params = new URLSearchParams();
        if (slug) params.set("category", slug);
        if (term.trim()) params.set("q", term.trim());
        if (filters.type) params.set("type", filters.type);
        if (sort !== "recommended") params.set("sort", sort);
        return params.size ? `/tours?${params}` : "/tours";
    }

    function cancelSearch() {
        if (timer.current !== null) clearTimeout(timer.current);
        timer.current = null;
        pendingVisit.current?.cancel();
        setSearching(false);
    }

    function search(term: string, sort: string, delay = 0) {
        cancelSearch();
        setSearching(true);
        const visit = () => {
            timer.current = null;
            router.get(filterUrl(filters.category ?? "", term, sort), {}, {
                only: ["tours", "filters"],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onCancelToken: (token) => { pendingVisit.current = token; },
                onFinish: () => {
                    pendingVisit.current = null;
                    setSearching(false);
                },
            });
        };
        if (delay) timer.current = setTimeout(visit, delay);
        else visit();
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        search(query, filters.sort);
    }

    return (
        <>
            <Head title="Zanzibar Tours | Coast Rider">
                <meta head-key="description" name="description" content={pageDescription} />
            </Head>
            <Navbar />
            <main>
                <section className="relative isolate overflow-hidden bg-[var(--ocean)] py-16 text-white sm:py-28">
                    <img src="/images/tours/safari-blue/gallery/aerial-shore.webp" alt="" fetchPriority="high"
                        className="absolute inset-0 -z-20 h-full w-full object-cover" />
                    <div className="absolute inset-0 -z-10 bg-[#071e40]/75" />
                    <div className="mx-auto max-w-7xl px-4 text-center sm:px-6">
                        <h1 className="font-display text-4xl font-extrabold tracking-tight sm:text-6xl">{pageTitle}</h1>
                        <p className="mx-auto mt-4 max-w-2xl text-white/90">{pageDescription}</p>
                    </div>
                </section>
                <section aria-label="Zanzibar tour catalogue" className="mx-auto max-w-7xl px-4 py-7 sm:px-6 sm:py-10 lg:px-8">
                    <nav aria-label="Tour categories" className="mb-6 flex flex-wrap gap-2">
                        {categoryOptions.map(({ name, slug }) => {
                            const selected = slug === (filters.category ?? "");
                            return <Link key={slug} href={filterUrl(slug, query, filters.sort)} onBefore={cancelSearch} aria-current={selected ? "page" : undefined}
                                className={`inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold ${selected ? "border-[var(--ocean)] bg-[var(--ocean)] text-white" : "border-slate-200 text-[var(--ocean)] hover:border-[var(--ocean)]"}`}>{name}</Link>;
                        })}
                    </nav>
                    <form action="/tours" method="get" onSubmit={submit} className="mb-7 flex flex-wrap items-end gap-3">
                        {filters.category && <input type="hidden" name="category" value={filters.category} />}
                        {filters.type && <input type="hidden" name="type" value={filters.type} />}
                        <label className="min-w-0 grow text-sm font-semibold">Search Zanzibar tours
                            <input name="q" type="search" maxLength={100} value={query} onChange={(event) => { setQuery(event.target.value); search(event.target.value, filters.sort, 300); }} placeholder="Search by tour or place" className="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 px-3 font-normal" />
                        </label>
                        <label className="min-w-0 grow text-sm font-semibold sm:grow-0">Sort by
                            <select name="sort" value={filters.sort} onChange={(event) => search(query, event.target.value)} className="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 font-normal">
                                <option value="recommended">Recommended</option><option value="price_low">Price: low to high</option>
                                <option value="price_high">Price: high to low</option><option value="duration">Duration</option><option value="name">Name: A to Z</option>
                            </select>
                        </label>
                        {(filters.q || filters.category || filters.type || filters.sort !== "recommended") && <Link href="/tours" onBefore={() => { cancelSearch(); setQuery(""); setSearching(false); }} className="inline-flex min-h-11 items-center text-sm font-bold text-[var(--ocean)] underline">Clear filters</Link>}
                    </form>
                    <p role="status" className="sr-only">{searching ? "Searching Zanzibar tours" : `${tours.data.length} tours shown`}</p>
                    {tours.data.length > 0 ? (
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {tours.data.map((tour) => tour.pricingUnit
                                ? <SafariPackageCard key={tour.slug} tour={tour} />
                                : <TourCard key={tour.slug} tour={tour} />)}
                        </div>
                    ) : <p className="rounded-2xl bg-slate-50 px-5 py-10 text-center text-slate-700">No tours match these filters.</p>}
                    {tours.last_page > 1 && <nav aria-label="Catalogue pages" className="mt-8 flex flex-wrap items-center justify-center gap-4 text-sm">
                        {tours.prev_page_url && <Link href={tours.prev_page_url} className="rounded-full border border-[var(--ocean)] px-4 py-2 font-bold text-[var(--ocean)]">Previous page</Link>}
                        <span>Page {tours.current_page} of {tours.last_page}</span>
                        {tours.next_page_url && <Link href={tours.next_page_url} className="rounded-full bg-[var(--ocean)] px-4 py-2 font-bold text-white">Next page</Link>}
                    </nav>}
                </section>
            </main>
            <Footer />
            <WhatsAppFloatingButton />
        </>
    );
}
