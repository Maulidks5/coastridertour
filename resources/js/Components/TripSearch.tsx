import { useEffect, useId, useState } from "react";
import { Link } from "@inertiajs/react";
import { Search } from "lucide-react";

type Match = { title: string; location: string | null; safari: boolean; url: string };

export function TripSearch({ query = "", live = false, hero = false }: { query?: string; live?: boolean; hero?: boolean }) {
  const [draft, setDraft] = useState(query);
  const [open, setOpen] = useState(false);
  const [response, setResponse] = useState<{ term: string; matches: Match[] | null } | null>(null);
  const resultsId = useId();
  const term = draft.trim();
  const showResults = live && open && term.length >= 2;
  const matches = response?.term === term ? response.matches : undefined;

  useEffect(() => {
    if (!showResults) return;

    const controller = new AbortController();
    const timer = setTimeout(async () => {
      try {
        const result = await fetch(`/tour-finder?${new URLSearchParams({ q: term })}`, {
          headers: { Accept: "application/json" },
          signal: controller.signal,
        });
        if (!result.ok) throw new Error("Search request failed");
        const items: Match[] = await result.json();
        if (!controller.signal.aborted) setResponse({ term, matches: items });
      } catch {
        if (!controller.signal.aborted) setResponse({ term, matches: null });
      }
    }, 250);

    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [showResults, term]);

  return (
    <div className="relative" onBlur={(event) => {
      if (!event.currentTarget.contains(event.relatedTarget)) setOpen(false);
    }} onKeyDown={(event) => {
      if (event.key === "Escape" && showResults) {
        event.preventDefault();
        setOpen(false);
      }
    }}>
      <form action="/tour-finder" method="get" role="search" className={`flex min-w-0 items-center gap-2 border border-slate-200 bg-white text-[var(--ocean)] shadow-lg ${hero ? "rounded-full p-1.5 sm:p-2" : "rounded-2xl p-1.5 sm:gap-3"}`}>
        <label className={`flex min-w-0 flex-1 items-center gap-2 text-slate-500 focus-within:ring-2 focus-within:ring-[var(--ocean)] ${hero ? "rounded-full px-3 sm:px-5" : "rounded-xl px-2 sm:px-3"}`}>
          <Search className="size-5 shrink-0 sm:size-6" aria-hidden="true" />
          <span className="sr-only">Search Zanzibar tours and Tanzania safaris</span>
          <input type="search" name="q" maxLength={100} defaultValue={query}
            aria-controls={showResults ? resultsId : undefined}
            onFocus={() => setOpen(true)}
            onChange={(event) => { setDraft(event.target.value); setOpen(true); }}
            placeholder={hero ? "Search trips..." : "Try Stone Town or Mikumi"} className={`w-full min-w-0 bg-transparent text-[var(--ocean)] outline-none placeholder:text-slate-500 ${hero ? "min-h-12 text-base sm:min-h-14 sm:text-lg" : "min-h-11 text-base"}`} />
        </label>
        <button type="submit" aria-label="Find trips" className={`grid shrink-0 place-items-center bg-[var(--gold)] font-bold text-[var(--ocean)] transition hover:brightness-105 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white ${hero ? "size-11 rounded-full sm:size-14" : "min-h-11 rounded-xl px-4 text-sm sm:px-6"}`}>
          <Search className={hero ? "size-5 sm:size-6" : "hidden"} aria-hidden="true" />
          <span className={hero ? "sr-only" : ""}>Find trips</span>
        </button>
      </form>
      {showResults && (
        <div id={resultsId} className="absolute inset-x-0 top-full z-20 mt-2 max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white text-left text-[var(--ocean)] shadow-xl">
          <p role="status" className={matches?.length ? "sr-only" : "px-4 py-3 text-sm text-slate-600"}>
            {matches === undefined ? "Searching…" : matches === null ? "Use Find trips to see results." : matches.length ? `${matches.length} suggested trips` : "No trips found. Try a different name or place."}
          </p>
          {!!matches?.length && <ul className="divide-y divide-slate-100">
            {matches.map((match) => (
              <li key={match.url}>
                <Link href={match.url} className="block px-4 py-2.5 hover:bg-slate-50 focus-visible:bg-slate-100">
                  <span className="block text-sm font-semibold">{match.title}</span>
                  <span className="block text-xs text-slate-600">{match.safari ? "Tanzania Safari" : "Zanzibar Tour"}{match.location && ` · ${match.location}`}</span>
                </Link>
              </li>
            ))}
          </ul>}
        </div>
      )}
    </div>
  );
}
