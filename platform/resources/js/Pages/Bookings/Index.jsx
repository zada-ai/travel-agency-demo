import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';

const badge = (s) => ({
    paid: 'bg-green-100 text-green-700', confirmed: 'bg-green-100 text-green-700',
    pending: 'bg-amber-100 text-amber-700', unpaid: 'bg-amber-100 text-amber-700',
    partial: 'bg-amber-100 text-amber-700',
    cancelled: 'bg-red-100 text-red-700', failed: 'bg-red-100 text-red-700',
    refunded: 'bg-ink-200 text-ink-700',
}[s] || 'bg-ink-100 text-ink-600');

export default function BookingsIndex({ bookings }) {
    const items = bookings?.data ?? [];

    return (
        <PublicLayout title="My bookings">
            <Head title="My bookings" />
            {items.length === 0 ? (
                <p className="text-sm text-ink-500">You have no bookings yet.</p>
            ) : (
                <div className="card overflow-x-auto p-0">
                    <table className="min-w-full divide-y divide-ink-100 text-sm">
                        <thead className="bg-ink-50 text-left text-xs uppercase text-ink-500">
                            <tr>
                                <th className="px-4 py-3">Reference</th><th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3">Status</th><th className="px-4 py-3">Payment</th>
                                <th className="px-4 py-3">Total</th><th className="px-4 py-3">Date</th><th></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-ink-100">
                            {items.map((b) => (
                                <tr key={b.id} className="hover:bg-ink-50">
                                    <td className="px-4 py-3 font-semibold text-ink-900">{b.reference}</td>
                                    <td className="px-4 py-3 capitalize">{b.type}</td>
                                    <td className="px-4 py-3"><span className={`rounded-full px-2 py-1 text-xs font-semibold capitalize ${badge(b.status)}`}>{b.status}</span></td>
                                    <td className="px-4 py-3"><span className={`rounded-full px-2 py-1 text-xs font-semibold capitalize ${badge(b.payment_status)}`}>{b.payment_status}</span></td>
                                    <td className="px-4 py-3 font-semibold">{b.currency} {b.total}</td>
                                    <td className="px-4 py-3 text-ink-500">{b.created_at}</td>
                                    <td className="px-4 py-3"><Link href={`/dashboard/bookings/${b.id}`} className="font-semibold text-brand-600">View</Link></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </PublicLayout>
    );
}
