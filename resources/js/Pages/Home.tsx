import { InstagramFeed, type InstagramPost } from "@/Components/InstagramFeed";
import { Head, Link } from "@inertiajs/react";
import { ArrowRight, Building2, BusFront, Compass, MapPinned, MessageCircle, TentTree } from "lucide-react";
import { Navbar } from "@/Components/Navbar";
import { Footer } from "@/Components/Footer";
import { TourCard } from "@/Components/TourCard";
import { WhatsAppFloatingButton } from "@/Components/WhatsAppFloatingButton";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";
import type { TourCardData } from "@/types/tour";
import { HeroSection, type HeroImage } from "@/Components/HeroSection";
import { TestimonialSlider, type PublicTestimonial } from "@/Components/TestimonialSlider";
import { ExperienceCollage, type ExperiencePhoto } from "@/Components/ExperienceCollage";

type Partner={name:string;icon:string;url:string|null};
const serviceLinks = [
    { href: "/tours", label: "Zanzibar Tours", icon: Compass },
    { href: "/safaris", label: "Tanzania Safaris", icon: TentTree },
    { href: "/transfers", label: "Airport & Hotel Transfers", icon: BusFront },
];
export default function HomePage({ tours, safaris, hero, meta, testimonials, partners, experiencePhotos = [], instagramPosts = [], featuredTransfers = [] }: { tours: TourCardData[]; safaris: TourCardData[]; hero: HeroImage | null; meta: { title: string; description: string }; testimonials: PublicTestimonial[]; partners:Partner[]; experiencePhotos?: ExperiencePhoto[]; instagramPosts?: InstagramPost[]; featuredTransfers?: { id: number; destination: string; price: number; capacity: number }[] }) {
    const site = useSiteConfig();
    const partnerIcons:{[key:string]:typeof Building2}={hotel:Building2,guide:MapPinned,camp:TentTree,transport:BusFront,company:Building2};

    return <div className="min-h-screen bg-white">
        <Head title={meta.title}>
            <meta head-key="description" name="description" content={meta.description} />
        </Head>
        <Navbar />
        <main>
            <HeroSection hero={hero} />
            <nav aria-label="Explore Coast Rider services" className="border-b border-slate-200 bg-slate-50">
                <div className="mx-auto grid max-w-7xl gap-2 px-4 py-3 sm:grid-cols-3 sm:px-6 sm:py-4 lg:px-8">
                    {serviceLinks.map(({ href, label, icon: Icon }) => (
                        <Link key={href} href={href} className="group flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-[var(--ocean)] transition hover:border-[var(--ocean)] sm:px-4">
                            <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-orange-50 text-[var(--accent)]"><Icon size={17} aria-hidden="true" /></span>
                            <span>{label}{href === "/transfers" && featuredTransfers.length > 0 && (
                                <span className="mt-0.5 block text-xs font-medium text-slate-600">
                                    {featuredTransfers.map(({ destination, price }) => `${destination} USD ${price.toLocaleString("en-US")}`).join(" · ")} / passenger
                                    <span className="block">Up to {Math.max(...featuredTransfers.map(({ capacity }) => capacity))} passengers</span>
                                </span>
                            )}</span>
                            <ArrowRight size={16} className="ml-auto shrink-0 transition group-hover:translate-x-0.5" aria-hidden="true" />
                        </Link>
                    ))}
                </div>
            </nav>
            <FeaturedExperiences title="Popular Zanzibar Tours" href="/tours" linkLabel="View all tours" items={tours} />
            <FeaturedExperiences title="Popular Tanzania Safaris" href="/safaris" linkLabel="View all safaris" items={safaris} />
            <ExperienceCollage photos={experiencePhotos} />
            {testimonials.length > 0 && <section className="bg-slate-50"><div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8"><div className="mx-auto mb-5 max-w-xl text-center"><h2 className="text-2xl font-extrabold sm:text-3xl">What travellers say</h2></div><TestimonialSlider items={testimonials}/><div className="mt-4 text-center"><Link href="/feedback" className="inline-flex items-center gap-1.5 text-xs font-bold text-[var(--ocean)]">Share your experience <ArrowRight className="h-3.5 w-3.5"/></Link></div></div></section>}
            <section className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-24">
                <div className="relative overflow-hidden rounded-[2rem]"><img src="/images/experiences/cta-zanzibar.webp" alt="A memorable Zanzibar island experience" className="aspect-[4/3] h-full w-full object-cover" /><div className="absolute bottom-4 left-4 rounded-2xl bg-white/95 px-4 py-3 shadow-lg backdrop-blur"><p className="text-xs font-bold uppercase tracking-[.16em] text-[var(--accent)]">Local to Zanzibar</p><p className="mt-1 font-bold text-[var(--ocean)]">Explore with people who know the island</p></div></div>
                <div><span className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[.2em] text-[var(--accent)]"><Compass className="h-4 w-4" /> About Coast Rider</span><h2 className="mt-4 text-3xl font-extrabold leading-tight sm:text-5xl">Your trip, made easy.</h2><p className="mt-5 max-w-xl leading-8 text-slate-600">Coast Rider Tour Company Limited connects you with memorable Zanzibar experiences and Tanzania safari journeys. We keep planning clear, personal and focused on how you want to travel.</p><Link href="/about" className="mt-7 inline-flex items-center gap-2 rounded-full border border-[var(--ocean)] px-6 py-3 font-bold text-[var(--ocean)] transition hover:bg-[var(--ocean)] hover:text-white">Meet Coast Rider Tour Company Limited <ArrowRight className="h-4 w-4" /></Link></div>
            </section>
            {partners.length>0&&<section className="border-y border-slate-100 bg-slate-50/70"><div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"><div className="flex flex-col items-center gap-5 lg:flex-row lg:justify-between"><div className="text-center lg:text-left"><p className="text-[10px] font-bold uppercase tracking-[.2em] text-[var(--accent)]">Our partners</p><h2 className="mt-1 text-lg font-extrabold text-[var(--ocean)]">A trusted local travel network</h2></div><div className="grid w-full grid-cols-2 gap-2 sm:grid-cols-4 lg:max-w-3xl">{partners.map((partner)=>{const Icon=partnerIcons[partner.icon]??Building2;const content=<><Icon className="h-4 w-4 text-[var(--turquoise)]"/><span>{partner.name}</span></>;return partner.url?<a key={partner.name} href={partner.url} target="_blank" rel="noopener noreferrer" className="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-xs font-bold text-slate-600 transition hover:border-[var(--turquoise)]">{content}</a>:<div key={partner.name} className="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-xs font-bold text-slate-600">{content}</div>})}</div></div></div></section>}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8"><div className="relative overflow-hidden rounded-[2rem] bg-[var(--ocean)] px-6 py-12 text-center text-white sm:px-12"><h2 className="text-3xl font-extrabold sm:text-4xl">Ready to plan your trip?</h2><p className="mx-auto mt-3 max-w-xl text-white/75">Tell us your dates, destination and travel style. We will help with the rest.</p><a href={getWhatsAppLink("Hello Coast Rider Tour Company Limited, I would like to plan my trip.", site)} target="_blank" rel="noopener noreferrer" className="mt-7 inline-flex items-center gap-2 rounded-full bg-primary px-7 py-3.5 font-bold text-white"><MessageCircle className="h-4 w-4" /> {site.whatsappNumber ? "Start on WhatsApp" : "Plan your trip"}</a></div></section>
            <InstagramFeed posts={instagramPosts} profileUrl={site.social.instagram} />
        </main>
        <Footer /><WhatsAppFloatingButton />
    </div>;
}

function FeaturedExperiences({ title, href, linkLabel, items }: {
    title: string;
    href: string;
    linkLabel: string;
    items: TourCardData[];
}) {
    if (!items.length) return null;

    return (
        <section className="mx-auto max-w-7xl py-5 sm:px-6 sm:py-8 lg:px-8">
            <div className="mb-3 flex flex-wrap items-baseline justify-between gap-x-4 px-4 sm:mb-5 sm:px-0">
                <h2 className="font-display text-2xl font-extrabold text-foreground sm:text-3xl">{title}</h2>
                <Link href={href} className="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-[var(--ocean)] hover:underline">
                    {linkLabel} <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </Link>
            </div>
            <div className="grid snap-x snap-mandatory auto-cols-[min(74vw,18rem)] grid-flow-col gap-3 overflow-x-auto px-4 pb-3 [scroll-padding-inline:1rem] sm:auto-cols-auto sm:grid-flow-row sm:grid-cols-3 sm:gap-4 sm:overflow-visible sm:px-0 sm:pb-0 lg:gap-6">
                {items.map((tour) => (
                    <div key={tour.slug} className="min-w-0 snap-start">
                        <TourCard tour={tour} compact />
                    </div>
                ))}
            </div>
        </section>
    );
}
