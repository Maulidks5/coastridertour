import { useEffect, useState } from "react";
import { router } from "@inertiajs/react";
import { analyticsId, analyticsPagePath, analyticsPreferenceKey, openAnalyticsSettings, readAnalyticsChoice, saveAnalyticsChoice } from "@/lib/analytics";

export function AnalyticsConsent() {
  const [choice, setChoice] = useState(readAnalyticsChoice);
  const [settingsOpen, setSettingsOpen] = useState(false);
  const [path, setPath] = useState(() => analyticsPagePath(window.location.pathname));

  useEffect(() => {
    if (!analyticsId) return;

    const navigate = router.on("navigate", ({ detail: { page } }) => setPath(analyticsPagePath(page.url)));
    const open = () => setSettingsOpen(true);
    const update = ({ key }: StorageEvent) => {
      if (key === analyticsPreferenceKey || key === null) setChoice(readAnalyticsChoice());
    };
    window.addEventListener(openAnalyticsSettings, open);
    window.addEventListener("storage", update);

    return () => {
      navigate();
      window.removeEventListener(openAnalyticsSettings, open);
      window.removeEventListener("storage", update);
    };
  }, []);

  if (!analyticsId || !path || (choice !== null && !settingsOpen)) return null;

  function save(next: "allowed" | "declined") {
    saveAnalyticsChoice(next);
    setChoice(next);
    setSettingsOpen(false);
  }

  return (
    <section aria-labelledby="analytics-settings-title" className="fixed inset-x-3 bottom-3 z-[100] rounded-2xl border border-slate-200 bg-white p-4 text-slate-900 shadow-xl sm:left-5 sm:right-auto sm:w-[26rem]">
      <h2 id="analytics-settings-title" className="font-display text-lg font-bold">Cookie settings</h2>
      <p className="mt-1 text-sm leading-5 text-slate-600">
        Allow optional analytics cookies to help us understand which pages and trips interest visitors.
        {" "}<a href="/privacy-policy" className="font-semibold text-[var(--ocean)] underline">Privacy policy</a>
      </p>
      <div className="mt-3 flex flex-wrap gap-2">
        <button type="button" onClick={() => save("allowed")} className="min-h-11 rounded-lg bg-[var(--ocean)] px-3 text-sm font-bold text-white">Allow analytics</button>
        <button type="button" onClick={() => save("declined")} className="min-h-11 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-[var(--ocean)]">Essential only</button>
        {settingsOpen && choice !== null && <button type="button" onClick={() => setSettingsOpen(false)} className="min-h-11 px-2 text-sm font-semibold underline">Close</button>}
      </div>
    </section>
  );
}
