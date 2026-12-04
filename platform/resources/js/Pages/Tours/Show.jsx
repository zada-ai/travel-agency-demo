import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function TourShow({ tour }) {
    const { auth } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        tour_departure_id: tour.departures?.[0]?.id ?? '',
        adults: 1, children: 0, infants: 0,
        lead_name: auth?.user?.name ?? '', lead_email: auth?.user?.email ?? '', lead_phone: '',
    });

    const submit = (e) => { e.preventDefault(); post(`/tours/${tour.slug}/book`); };

    return (
        <PublicLayout title={tour.title}>
            <Head title={tour.title} />
            <div className="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <div className="lg:col-span-2 space-y-6">
                    <div className="h-64 rounded-2xl bg-gradient-to-br from-brand-100 to-brand-50" />
                    <div className="card">
                        <h2 className="text-lg font-semibold text-ink-900">Overview</h2>
                        <p className="mt-2 whitespace-pre-line text-sm text-ink-600">{tour.description || tour.summary}</p>
                    </div>
                    {tour.itineraries?.length > 0 && (
                        <div className="card">
                            <h2 className="text-lg font-semibold text-ink-900">Itinerary</h2>
                            <ol className="mt-3 space-y-3">
                                {tour.itineraries.map((it) => (
                                    <li key={it.id} className="border-l-2 border-brand-200 pl-4">
                                        <p className="font-semibold text-ink-800">Day {it.day_no}: {it.title}</p>
                                        <p className="text-sm text-ink-500">{it.description}</p>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    )}
                </div>

                <div className="space-y-4">
                    <div className="card">
                        <p className="text-sm text-ink-400">From</p>
                        <p className="text-3xl font-bold text-brand-700">{tour.currency} {tour.discount_price ?? tour.base_price}</p>
                        <p className="mt-1 text-sm text-ink-500">{tour.duration_days} days · per person</p>

                        {auth?.user ? (
                            <form onSubmit={submit} className="mt-4 space-y-3">
                                <select value={data.tour_departure_id} onChange={(e) => setData('tour_departure_id', e.target.value)} className="w-full rounded-lg border-ink-200 text-sm">
                                    <option value="">Select a departure…</option>
                                    {tour.departures?.map((d) => (
                                        <option key={d.id} value={d.id}>{d.departs_on} ({Math.max(0, d.seats_total - d.seats_booked)} seats)</option>
                                    ))}
                                </select>
                                <div className="grid grid-cols-3 gap-2">
                                    <label className="text-xs text-ink-500">Adults<input type="number" min="1" value={data.adults} onChange={(e) => setData('adults', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" /></label>
                                    <label className="text-xs text-ink-500">Children<input type="number" min="0" value={data.children} onChange={(e) => setData('children', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" /></label>
                                    <label className="text-xs text-ink-500">Infants<input type="number" min="0" value={data.infants} onChange={(e) => setData('infants', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" /></label>
                                </div>
                                <input value={data.lead_name} onChange={(e) => setData('lead_name', e.target.value)} placeholder="Lead traveler name" className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.lead_email} onChange={(e) => setData('lead_email', e.target.value)} placeholder="Email" className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.lead_phone} onChange={(e) => setData('lead_phone', e.target.value)} placeholder="Phone" className="w-full rounded-lg border-ink-200 text-sm" />
                                {Object.values(errors)[0] && <p className="text-xs text-red-600">{Object.values(errors)[0]}</p>}
                                <button disabled={processing} className="btn-brand w-full">{processing ? 'Booking…' : 'Book this tour'}</button>
                            </form>
                        ) : (
                            <Link href="/login" className="btn-brand mt-4 block text-center">Log in to book</Link>
                        )}
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
