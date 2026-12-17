import { useForm } from "@inertiajs/react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminPageHeader } from "@/Components/AdminUi";

type Highlight = { title: string; description: string; icon: string; is_active: boolean };

const icons = ["users", "car", "message", "award", "sparkles", "heart", "shield"];

export default function HomeContent({ highlights }: { highlights: Highlight[] }) {
  const { data, setData, put, processing, errors } = useForm({ sections: { why: highlights } });

  function update(index: number, changes: Partial<Highlight>) {
    setData("sections", { why: data.sections.why.map((item, position) => position === index ? { ...item, ...changes } : item) });
  }

  return (
    <AdminLayout title="About page highlights">
      <AdminPageHeader eyebrow="Website content" title="About page highlights" description="Edit the cards shown in the Why travel with us section of the About page." />
      <form className="mt-6 grid gap-4 sm:grid-cols-2" onSubmit={(event) => {
        event.preventDefault();
        put("/admin/cms/home", { preserveScroll: true });
      }}>
        {data.sections.why.map((item, index) => (
          <fieldset key={item.title} className="grid gap-4 rounded-xl border border-slate-200 bg-white p-4">
            <legend className="px-2 font-semibold">{item.title}</legend>
            <label className="grid gap-2 text-sm">
              Description
              <textarea rows={3} maxLength={1000} value={item.description} onChange={(event) => update(index, { description: event.target.value })} className="rounded-lg border border-slate-300 p-2" />
            </label>
            <label className="grid gap-2 text-sm">
              Icon
              <select value={icons.includes(item.icon) ? item.icon : "sparkles"} onChange={(event) => update(index, { icon: event.target.value })} className="rounded-lg border border-slate-300 p-2 capitalize">
                {icons.map((icon) => <option key={icon}>{icon}</option>)}
              </select>
            </label>
            <label className="flex items-center gap-2 text-sm">
              <input type="checkbox" checked={item.is_active} onChange={(event) => update(index, { is_active: event.target.checked })} /> Show on About page
            </label>
          </fieldset>
        ))}
        {Object.keys(errors).length > 0 && <p role="alert" className="text-sm text-rose-700 sm:col-span-2">Check the highlight fields and try again.</p>}
        <button disabled={processing} className="justify-self-start rounded-xl bg-[var(--ocean)] px-5 py-3 text-sm font-bold text-white disabled:opacity-60">{processing ? "Saving…" : "Save highlights"}</button>
      </form>
    </AdminLayout>
  );
}
