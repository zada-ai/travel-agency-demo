import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function PackageShow({ package: pkg }) {
    const { auth } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        package_departure_id: pkg.departures?.[0]?.id ?? '',
        room_type: pkg.rooms?.[0]?.room_type ?? '',
        full_name: auth?.user?.name ?? '', passport_no: '', phone: '', email: auth?.user?.email ?? '',
    });
    const submit = (e) => { e.preventDefault(); post(`/packages/${pkg.slug}/register`); };

    return (
        <PublicLayout title={pkg.title}>
            <Head title={pkg.title} />
            <div className="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <div className="lg:col-span-2 space-y-6">
                    <div className="h-64 rounded-2xl bg-gradient-to-br from-brand-100 to-brand-50" />
                    <div className="card">
                        <span className="rounded-full bg-accent-50 px-3 py-1 text-xs font-semibold capitalize text-accent-700">{pkg.type}</span>
                        <h2 className="mt-3 text-lg font-semibold text-ink-900">About this package</h2>
                        <p className="mt-2 whitespace-pre-line text-sm text-ink-600">{pkg.description}</p>
                        <div className="mt-4 grid grid-cols-2 gap-4 text-sm">
                            <div><p className="text-ink-400">Makkah hotel</p><p className="font-semibold">{pkg.hotel_makkah || '—'}</p></div>
                            <div><p className="text-ink-400">Madinah hotel</p><p className="font-semibold">{pkg.hotel_madinah || '—'}</p></div>
                        </div>
                    </div>
                </div>
                <div className="space-y-4">
                    <div className="card">
                        <p className="text-sm text-ink-400">From</p>
                        <p className="text-3xl font-bold text-brand-700">{pkg.currency} {pkg.base_price}</p>
                        <p className="mt-1 text-sm text-ink-500">{pkg.duration_days} days</p>

                        {auth?.user ? (
                            <form onSubmit={submit} className="mt-4 space-y-3">
                                {pkg.rooms?.length > 0 && (
                                    <select value={data.room_type} onChange={(e) => setData('room_type', e.target.value)} className="w-full rounded-lg border-ink-200 text-sm">
                                        {pkg.rooms.map((r) => <option key={r.id} value={r.room_type}>{r.room_type} — {pkg.currency} {r.price}</option>)}
                                    </select>
                                )}
                                <select value={data.package_departure_id} onChange={(e) => setData('package_departure_id', e.target.value)} className="w-full rounded-lg border-ink-200 text-sm">
                                    <option value="">Select a departure…</option>
                                    {pkg.departures?.map((d) => <option key={d.id} value={d.id}>{d.departs_on}</option>)}
                                </select>
                                <input value={data.full_name} onChange={(e) => setData('full_name', e.target.value)} placeholder="Pilgrim full name" className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.passport_no} onChange={(e) => setData('passport_no', e.target.value)} placeholder="Passport no." className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.phone} onChange={(e) => setData('phone', e.target.value)} placeholder="Phone" className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.email} onChange={(e) => setData('email', e.target.value)} placeholder="Email" className="w-full rounded-lg border-ink-200 text-sm" />
                                {Object.values(errors)[0] && <p className="text-xs text-red-600">{Object.values(errors)[0]}</p>}
                                <button disabled={processing} className="btn-brand w-full">{processing ? 'Registering…' : 'Register pilgrim'}</button>
                                <p className="text-center text-xs text-ink-400">Upload documents & pay next · admin approval follows</p>
                            </form>
                        ) : (
                            <Link href="/login" className="btn-brand mt-4 block text-center">Log in to register</Link>
                        )}
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
