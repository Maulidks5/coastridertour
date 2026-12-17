import { useId, useState } from "react";
import { Minus, Plus } from "lucide-react";

type Props = {
  label: string;
  value: number;
  min: number;
  max: number;
  onChange: (value: number) => void;
  error?: string;
  live?: boolean;
  layout?: "stacked" | "inline";
  description?: string;
};

const stepButton = "grid size-11 shrink-0 place-items-center text-[var(--ocean)] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ocean)] disabled:opacity-35";

export function GuestCountField({ label, value, min, max, onChange, error, live = false, layout = "stacked", description }: Props) {
  const id = useId();
  const [draft, setDraft] = useState<string | null>(null);
  const count = draft ? Math.min(max, Math.max(min, Number(draft))) : value;
  const target = label.toLowerCase();
  const inline = layout === "inline";
  const buttonClass = inline ? `${stepButton} rounded-full border border-slate-200 bg-white hover:bg-orange-50` : `${stepButton} rounded-lg bg-slate-100 hover:bg-sky-100`;

  function commit(next: number) {
    setDraft(null);
    if (next !== value) onChange(next);
  }

  return (
    <div className={inline ? "flex min-w-0 flex-wrap items-center justify-between gap-x-2 gap-y-1.5" : "grid min-w-0 content-start gap-1.5"}>
      <div className="min-w-0">
        <label htmlFor={id} className={inline ? "text-sm font-bold text-[var(--ocean)]" : "text-xs font-bold text-slate-600"}>{label}</label>
        {description && <p id={`${id}-description`} className="text-xs leading-relaxed text-slate-600">{description}</p>}
      </div>
      <div className={inline ? "flex shrink-0 items-center gap-1.5" : "flex min-w-0 items-center gap-1 rounded-xl border border-slate-200 bg-white p-1"}>
        <button type="button" aria-label={`Decrease ${target}`} disabled={count <= min} onClick={() => commit(count - 1)} className={buttonClass}>
          <Minus aria-hidden="true" className="size-4" />
        </button>
        <input
          id={id}
          type="text"
          inputMode="numeric"
          autoComplete="off"
          value={draft ?? value}
          aria-invalid={Boolean(error)}
          aria-describedby={[description && `${id}-description`, error && `${id}-error`].filter(Boolean).join(" ") || undefined}
          onFocus={(event) => event.currentTarget.select()}
          onInput={(event) => {
            const next = event.currentTarget.value;
            if (/^\d*$/.test(next) && next.length <= (live ? String(max).length : 2)) {
              setDraft(next);
              if (live && next) onChange(Math.min(max, Math.max(min, Number(next))));
            } else {
              event.currentTarget.value = String(draft ?? value);
            }
          }}
          onBlur={() => commit(count)}
          onKeyDown={(event) => {
            if (event.key === "Enter") {
              event.preventDefault();
              event.currentTarget.blur();
            }
          }}
          className={`h-11 min-w-0 rounded-md bg-transparent px-0.5 text-center text-base font-semibold tabular-nums text-slate-900 outline-none focus:ring-2 focus:ring-sky-700 ${inline ? "w-9" : "w-full"}`}
        />
        <button type="button" aria-label={`Increase ${target}`} disabled={count >= max} onClick={() => commit(count + 1)} className={buttonClass}>
          <Plus aria-hidden="true" className="size-4" />
        </button>
      </div>
      {error && <p id={`${id}-error`} className={`text-xs font-semibold text-red-700 ${inline ? "w-full" : ""}`}>{error}</p>}
    </div>
  );
}
