import { ArrowUpRight } from "lucide-react";

export type InstagramPost = {
    id: string;
    image: string;
    url: string;
    caption: string;
};

export function InstagramFeed({ posts, profileUrl }: { posts: InstagramPost[]; profileUrl: string }) {
    if (posts.length === 0 && !profileUrl) return null;

    return (
        <section aria-labelledby="instagram-heading" className="bg-[var(--sand)]">
            <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="instagram-heading" className="font-display text-2xl font-extrabold text-[var(--ocean)] sm:text-3xl">Latest from Instagram</h2>
                    {profileUrl && <a href={profileUrl} target="_blank" rel="noopener noreferrer" className="inline-flex min-h-11 items-center gap-2 rounded-full bg-[var(--ocean)] px-4 text-sm font-bold text-white hover:bg-primary">
                        <ArrowUpRight aria-hidden="true" className="h-4 w-4" /> Follow Coast Rider
                    </a>}
                </div>
                {posts.length > 0 && (
                    <ul className="mt-6 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 sm:grid sm:grid-cols-3">
                        {posts.map(post => (
                            <li key={post.id} className="w-[78%] min-w-0 shrink-0 snap-start sm:w-auto">
                                <a href={post.url} target="_blank" rel="noopener noreferrer" className="group block overflow-hidden rounded-xl border bg-white focus-visible:outline-offset-[-3px]">
                                    <img src={post.image} alt="" loading="lazy" referrerPolicy="no-referrer" className="aspect-[4/5] w-full bg-white object-contain" />
                                    <p className="flex items-center justify-between gap-2 p-3 text-sm font-semibold text-[var(--ocean)]">
                                        <span className="line-clamp-2">{post.caption || "View post on Instagram"}</span>
                                        <ArrowUpRight aria-hidden="true" className="h-4 w-4 shrink-0 transition group-hover:-translate-y-0.5" />
                                    </p>
                                </a>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </section>
    );
}
