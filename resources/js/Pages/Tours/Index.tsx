import { Head, Link } from "@inertiajs/react";
import { MessageCircle } from "lucide-react";
import { Footer } from "@/Components/Footer";
import { Navbar } from "@/Components/Navbar";
import { TourCard } from "@/Components/TourCard";
import { WhatsAppFloatingButton } from "@/Components/WhatsAppFloatingButton";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";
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
    basePath: string;
    isSafari?: boolean;
    isKilimanjaro?: boolean;
    eyebrow?: string;
    pageTitle?: string;
    pageDescription?: string;
};

export default function ToursIndex({ tours, categories, filters, basePath, isSafari = false, isKilimanjaro = false, eyebrow, pageTitle, pageDescription }: Props) {
    const site = useSiteConfig();
    const title = pageTitle || (isSafari ? "Tanzania safaris, planned simply" : "Choose your island experience");
    const description = pageDescription || (isSafari ? "Start from Zanzibar or mainland Tanzania and let us shape a safari around your time and travel style." : "A simple collection of tours across Zanzibar's beaches, culture, nature and ocean.");
    const fullDayTours = tours.data.filter(tour => /full\s*day/i.test(tour.duration));
    const halfDayTours = tours.data.filter(tour => !/full\s*day/i.test(tour.duration));
    return <div className="min-h-screen bg-white">
        <Head><title>{`${isKilimanjaro ? "Kilimanjaro Treks" : isSafari ? "Tanzania Safaris" : "Zanzibar Tours"} | Coast Rider Tour Company Limited`}</title><meta name="description" content={description} /></Head>
        <Navbar />
        <main>
            <section className="relative isolate overflow-hidden py-24 text-white sm:py-32">
                <img src={isKilimanjaro ? "/images/tours/kilimanjaro-day-hike/gallery/rainforest-stream.webp" : isSafari ? "/images/experiences/hero-safari.webp" : "/images/experiences/hero-ocean.webp"} alt={isKilimanjaro ? "Rainforest on Kilimanjaro’s lower slopes" : isSafari ? "Tanzania safari landscape" : "Turquoise waters of Zanzibar"} className="absolute inset-0 -z-20 h-full w-full object-cover" />
                <div className="absolute inset-0 -z-10 bg-[var(--ocean)]/70" />
                <div className="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8"><p className="text-xs font-bold uppercase tracking-[.22em] text-[var(--turquoise)]">{eyebrow || (isSafari ? "Mainland Tanzania" : "Explore Zanzibar")}</p><h1 className="mt-3 text-4xl font-extrabold sm:text-6xl">{title}</h1><p className="mx-auto mt-4 max-w-2xl text-white/75">{description}</p></div>
            </section>
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                {!isSafari && !isKilimanjaro && (
                    <form action={basePath} method="get" key={JSON.stringify(filters)} className="mb-10 flex flex-wrap items-end gap-4 rounded-2xl border bg-[var(--sand)] p-4 sm:p-6">
                        <label className="min-w-0 flex-[2_1_13rem] text-sm font-semibold">
                            Search Zanzibar tours
                            <input name="q" type="search" maxLength={100} defaultValue={filters.q} placeholder="Search by tour or place" className="mt-1.5 w-full rounded-xl border bg-white px-3 py-2.5 font-normal focus-visible:outline-primary" />
                        </label>
                        <label className="min-w-0 flex-[1_1_11rem] text-sm font-semibold">
                            Category
                            <select name="category" defaultValue={filters.category ?? ""} className="mt-1.5 w-full rounded-xl border bg-white px-3 py-2.5 font-normal focus-visible:outline-primary">
                                <option value="">All categories</option>
                                {categories.map(({ name, slug }) => <option value={slug} key={slug}>{name}</option>)}
                            </select>
                        </label>
                        {filters.type && <input type="hidden" name="type" value={filters.type} />}
                        {filters.sort !== "recommended" && <input type="hidden" name="sort" value={filters.sort} />}
                        <button type="submit" className="rounded-xl bg-[var(--ocean)] px-5 py-2.5 text-sm font-bold text-white hover:bg-primary">Search</button>
                        {(filters.q || filters.category || filters.type || filters.sort !== "recommended") && (
                            <Link href={basePath} className="px-2 py-2.5 text-sm font-bold text-primary hover:underline">Clear filters</Link>
                        )}
                    </form>
                )}
                {tours.data.length > 0 ? (isSafari || isKilimanjaro)
                    ? <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">{tours.data.map((tour) => <TourCard key={tour.slug} tour={tour} />)}</div>
                    : <div className="space-y-16">
                        {halfDayTours.length > 0 && <TourGroup eyebrow="Short & easy" title="Half-Day Zanzibar Tours" description="Ideal for a relaxed morning or afternoon experience." tours={halfDayTours} />}
                        {fullDayTours.length > 0 && <TourGroup eyebrow="More time to explore" title="Full-Day Zanzibar Tours" description="Complete island and ocean experiences planned for the day." tours={fullDayTours} />}
                    </div>
                    : <div className="rounded-3xl bg-slate-50 px-6 py-16 text-center"><h2 className="text-2xl font-bold">{filters.q || filters.category || filters.type ? "No matching experiences" : isSafari ? "Safari ideas are being prepared" : "Tours are being prepared"}</h2><p className="mt-2 text-slate-500">Contact us and we will recommend the right {isSafari ? "Tanzania safari" : "Zanzibar experience"}.</p></div>}
                {tours.last_page > 1 && (
                    <nav aria-label="Catalogue pages" className="mt-10 flex flex-wrap items-center justify-center gap-4">
                        {tours.prev_page_url && (
                            <Link href={tours.prev_page_url} className="rounded-full border border-[var(--ocean)] px-5 py-2.5 text-sm font-bold text-[var(--ocean)] hover:bg-[var(--sand)]">
                                Previous page
                            </Link>
                        )}
                        <span className="text-sm text-slate-600">Page {tours.current_page} of {tours.last_page}</span>
                        {tours.next_page_url && (
                            <Link href={tours.next_page_url} className="rounded-full bg-[var(--ocean)] px-5 py-2.5 text-sm font-bold text-white hover:bg-primary">
                                Next page
                            </Link>
                        )}
                    </nav>
                )}
            </section>
            <section className="bg-slate-50"><div className="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6"><h2 className="text-3xl font-extrabold">Need help choosing?</h2><p className="mt-3 text-slate-500">Tell us your dates, group size and interests. Our local team will guide you.</p><a href={getWhatsAppLink(isSafari ? "Hello Coast Rider Tour Company Limited, please help me plan a Tanzania safari." : "Hello Coast Rider Tour Company Limited, please help me choose a Zanzibar tour.", site)} target="_blank" rel="noopener noreferrer" className="mt-7 inline-flex items-center gap-2 rounded-full bg-[#25D366] px-7 py-3.5 font-bold text-white"><MessageCircle className="h-4 w-4" /> {site.whatsappNumber ? "Ask on WhatsApp" : "Contact us"}</a></div></section>
        </main>
        <Footer /><WhatsAppFloatingButton />
    </div>;
}

function TourGroup({ eyebrow, title, description, tours }: { eyebrow: string; title: string; description: string; tours: TourCardData[] }) {
    return <section>
        <div><p className="text-xs font-bold uppercase tracking-[.2em] text-[var(--accent)]">{eyebrow}</p><h2 className="mt-2 text-3xl font-extrabold">{title}</h2><p className="mt-2 text-sm text-slate-500">{description}</p></div>
        <div className="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">{tours.map(tour => <TourCard key={tour.slug} tour={tour} />)}</div>
    </section>;
}
