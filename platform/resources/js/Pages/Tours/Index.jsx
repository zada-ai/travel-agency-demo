import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';

export default function ToursIndex({ tours }) {
    const items = tours?.data ?? [];

    return (
        <PublicLayout title="Tour packages">
            <Head title="Tours" />
            {items.length === 0 ? (
                <p className="text-sm text-ink-500">No tours published yet. Add some from the admin panel.</p>
            ) : (
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {items.map((t) => (
                        <Link key={t.id} href={`/tours/${t.slug}`} className="card transition hover:-translate-y-1 hover:shadow-md">
                            <div className="mb-3 h-40 rounded-xl bg-gradient-to-br from-brand-100 to-brand-50" />
                            <h3 className="text-lg font-semibold text-ink-900">{t.title}</h3>
                            <p className="mt-1 line-clamp-2 text-sm text-ink-500">{t.summary}</p>
                            <div className="mt-4 flex items-center justify-between">
                                <span className="text-sm text-ink-400">{t.duration_days} days</span>
                                <span className="font-bold text-brand-700">{t.currency} {t.price}</span>
                            </div>
                        </Link>
                    ))}
                </div>
            )}
        </PublicLayout>
    );
}
