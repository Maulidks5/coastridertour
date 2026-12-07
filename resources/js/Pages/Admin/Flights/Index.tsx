import { Link } from "@inertiajs/react";
import { Plane } from "lucide-react";
import { AdminLayout } from "@/Components/AdminLayout";
import { AdminEmptyState, AdminFilterTabs, AdminPageHeader, AdminPagination, AdminTableShell, adminTableCellClass, adminTableHeadClass, adminTableHeaderCellClass, adminTableRowClass } from "@/Components/AdminUi";

type Enquiry = { reference: string; name: string; origin: string; destination: string; departure_date: string; status: string };
type PageLinks = { url: string | null; label: string; active: boolean }[];

export default function Index({ enquiries, statuses, status }: {
    enquiries: { data: Enquiry[]; links: PageLinks }; statuses: Record<string, string>; status: string | null;
}) {
    const base = "/admin/flight-enquiries";
    return <AdminLayout title="Flight enquiries">
        <AdminPageHeader eyebrow="Bookings & requests" title="Flight enquiries" description="Review flight requests, manage quotes and record issued tickets." />
        <AdminTableShell toolbar={<AdminFilterTabs items={[
            { label: "All", href: base, active: !status },
            ...Object.entries(statuses).map(([key, label]) => ({ label, href: `${base}?status=${key}`, active: key === status })),
        ]} />}>
            {enquiries.data.length ? <table className="w-full min-w-[38rem] text-left text-sm">
                <thead className={adminTableHeadClass}><tr>
                    {["Reference", "Traveller", "Route", "Departure", "Status"].map(label => <th key={label} scope="col" className={adminTableHeaderCellClass}>{label}</th>)}
                </tr></thead>
                <tbody>{enquiries.data.map(flight => <tr key={flight.reference} className={adminTableRowClass}>
                    <td className={adminTableCellClass}><Link className="font-bold text-primary underline-offset-4 hover:underline" href={`${base}/${flight.reference}`}>{flight.reference}</Link></td>
                    <td className={adminTableCellClass}>{flight.name}</td>
                    <td className={adminTableCellClass}>{flight.origin} → {flight.destination}</td>
                    <td className={adminTableCellClass}>{flight.departure_date.slice(0, 10)}</td>
                    <td className={adminTableCellClass}>{statuses[flight.status]}</td>
                </tr>)}</tbody>
            </table> : <AdminEmptyState icon={Plane} title="No flight enquiries" description="New flight requests will appear here." />}
        </AdminTableShell>
        <AdminPagination links={enquiries.links} />
    </AdminLayout>;
}
