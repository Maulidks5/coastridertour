import { useId, useState } from "react";
import { Minus, Plus } from "lucide-react";

type Props = {
  label: string;
  value: number;
  min: number;
  max: number;
  onChange: (value: number) => void;
  error?: string;
};

const stepButton = "grid size-11 shrink-0 place-items-center rounded-lg bg-slate-100 text-[var(--ocean)] transition hover:bg-sky-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ocean)] disabled:opacity-35";

export function GuestCountField({ label, value, min, max, onChange, error }: Props) {
  const id = useId();
  const [draft, setDraft] = useState<string | null>(null);
  const count = draft ? Math.min(max, Math.max(min, Number(draft))) : value;
  const target = label.toLowerCase();

  function commit(next: number) {
    setDraft(null);
    if (next !== value) onChange(next);
  }

  return (
    <div className="grid min-w-0 content-start gap-1.5">
      <label htmlFor={id} className="text-xs font-bold text-slate-600">{label}</label>
      <div className="flex min-w-0 items-center gap-1 rounded-xl border border-slate-200 bg-white p-1">
        <button type="button" aria-label={`Decrease ${target}`} disabled={count <= min} onClick={() => commit(count - 1)} className={stepButton}>
          <Minus aria-hidden="true" className="size-4" />
        </button>
        <input
          id={id}
          type="text"
          inputMode="numeric"
          autoComplete="off"
          value={draft ?? value}
          aria-invalid={Boolean(error)}
          aria-describedby={error ? `${id}-error` : undefined}
          onFocus={(event) => event.currentTarget.select()}
          onInput={(event) => {
            const next = event.currentTarget.value;
            if (/^\d{0,2}$/.test(next)) setDraft(next);
            else event.currentTarget.value = String(draft ?? value);
          }}
          onBlur={() => commit(count)}
          onKeyDown={(event) => {
            if (event.key === "Enter") {
              event.preventDefault();
              event.currentTarget.blur();
            }
          }}
          className="h-11 w-full min-w-0 rounded-md bg-transparent px-0.5 text-center text-base font-semibold tabular-nums text-slate-900 outline-none focus:ring-2 focus:ring-sky-700"
        />
        <button type="button" aria-label={`Increase ${target}`} disabled={count >= max} onClick={() => commit(count + 1)} className={stepButton}>
          <Plus aria-hidden="true" className="size-4" />
        </button>
      </div>
      {error && <p id={`${id}-error`} className="text-xs font-semibold text-red-700">{error}</p>}
    </div>
  );
}
