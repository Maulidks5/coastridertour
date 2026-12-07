import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminPageHeader } from "@/Components/AdminUi";

export default function Account({ account }: { account: { name: string; email: string } }) {
  const { data, setData, patch, reset, processing, errors } = useForm({
    name: account.name,
    email: account.email,
    current_password: "",
    password: "",
    password_confirmation: "",
  });

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    patch("/admin/account", {
      onFinish: () => reset("current_password", "password", "password_confirmation"),
    });
  }

  return (
    <AdminLayout title="My account">
      <AdminPageHeader eyebrow="System" title="My account" description="Update the name, email and password you use in the admin dashboard." />
      <form onSubmit={submit} className="mt-6 grid max-w-2xl gap-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
        <div className="grid gap-4 sm:grid-cols-2">
          <label className="grid gap-1.5 text-sm font-semibold">
            Name
            <input required maxLength={120} autoComplete="name" value={data.name} onChange={(event) => setData("name", event.target.value)} className={input} />
            {errors.name && <span role="alert" className="text-rose-700">{errors.name}</span>}
          </label>
          <label className="grid gap-1.5 text-sm font-semibold">
            Login email
            <input required type="email" maxLength={190} autoComplete="username" value={data.email} onChange={(event) => setData("email", event.target.value)} className={input} />
            {errors.email && <span role="alert" className="text-rose-700">{errors.email}</span>}
          </label>
        </div>
        <label className="grid gap-1.5 text-sm font-semibold">
          Current password
          <input required type="password" autoComplete="current-password" value={data.current_password} onChange={(event) => setData("current_password", event.target.value)} className={input} />
          {errors.current_password && <span role="alert" className="text-rose-700">{errors.current_password}</span>}
        </label>
        <fieldset className="grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2">
          <legend className="pr-3 text-sm font-bold">Change password (optional)</legend>
          <label className="grid gap-1.5 text-sm font-semibold">
            New password
            <input type="password" minLength={8} autoComplete="new-password" value={data.password} onChange={(event) => setData("password", event.target.value)} className={input} />
            {errors.password && <span role="alert" className="text-rose-700">{errors.password}</span>}
          </label>
          <label className="grid gap-1.5 text-sm font-semibold">
            Confirm new password
            <input type="password" required={Boolean(data.password)} autoComplete="new-password" value={data.password_confirmation} onChange={(event) => setData("password_confirmation", event.target.value)} className={input} />
          </label>
        </fieldset>
        <button disabled={processing} className="justify-self-start rounded-xl bg-[var(--ocean)] px-5 py-3 text-sm font-bold text-white disabled:opacity-60">
          {processing ? "Saving…" : "Save account"}
        </button>
      </form>
    </AdminLayout>
  );
}

const input = "min-w-0 w-full rounded-xl border border-slate-200 px-3 py-2.5 font-normal focus:border-[var(--accent)]";
