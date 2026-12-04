import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';

export default function VisaIndex({ visaTypes = [] }) {
    return (
        <PublicLayout title="Visa services">
            <Head title="Visa" />
            {visaTypes.length === 0 ? (
                <p className="text-sm text-ink-500">No visa types published yet. Add some from the admin panel.</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {visaTypes.map((v) => (
                        <Link key={v.id} href={`/visa/${v.slug}`} className="card transition hover:-translate-y-1 hover:shadow-md">
                            <div className="flex items-center justify-between">
                                <h3 className="text-lg font-semibold text-ink-900">{v.name}</h3>
                                <span className="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 capitalize">{v.entry_type}</span>
                            </div>
                            <p className="mt-1 text-sm text-ink-500">{v.country}</p>
                            <div className="mt-4 flex items-center justify-between text-sm">
                                <span className="text-ink-400">~{v.processing_days ?? '—'} days</span>
                                <span className="font-bold text-brand-700">{v.currency} {v.fee}</span>
                            </div>
                        </Link>
                    ))}
                </div>
            )}
        </PublicLayout>
    );
}
