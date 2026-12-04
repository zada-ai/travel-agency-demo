import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function PackagesIndex({ packages, type, types = [] }) {
    const items = packages?.data ?? [];
    const filter = (t) => router.get('/packages', t ? { type: t } : {}, { preserveScroll: true });

    return (
        <PublicLayout title="Hajj · Umrah · Ziyarah">
            <Head title="Hajj & Umrah Packages" />

            <div className="mb-6 flex flex-wrap gap-2">
                <button onClick={() => filter(null)} className={`rounded-full px-4 py-1.5 text-sm font-semibold ${!type ? 'bg-brand-600 text-white' : 'bg-white text-ink-600 border border-ink-200'}`}>All</button>
                {types.map((t) => (
                    <button key={t} onClick={() => filter(t)} className={`rounded-full px-4 py-1.5 text-sm font-semibold capitalize ${type === t ? 'bg-brand-600 text-white' : 'bg-white text-ink-600 border border-ink-200'}`}>{t}</button>
                ))}
            </div>

            {items.length === 0 ? (
                <p className="text-sm text-ink-500">No packages published yet. Add some from the admin panel.</p>
            ) : (
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {items.map((p) => (
                        <Link key={p.id} href={`/packages/${p.slug}`} className="card transition hover:-translate-y-1 hover:shadow-md">
                            <div className="mb-3 flex items-center justify-between">
                                <span className="rounded-full bg-accent-50 px-3 py-1 text-xs font-semibold capitalize text-accent-700">{p.type}</span>
                                <span className="text-sm text-ink-400">{p.duration_days} days</span>
                            </div>
                            <h3 className="text-lg font-semibold text-ink-900">{p.title}</h3>
                            <p className="mt-1 text-sm text-ink-500">Makkah: {p.hotel_makkah || '—'} · Madinah: {p.hotel_madinah || '—'}</p>
                            <div className="mt-4 text-right font-bold text-brand-700">{p.currency} {p.price}</div>
                        </Link>
                    ))}
                </div>
            )}
        </PublicLayout>
    );
}
