import PublicLayout from '@/Layouts/PublicLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

export default function FlightsIndex({ provider, criteria = {}, results, error }) {
    const [form, setForm] = useState({
        origin: criteria.origin || '',
        destination: criteria.destination || '',
        depart: criteria.depart || '',
        returnDate: criteria.returnDate || '',
        adults: criteria.adults || 1,
    });

    const set = (k) => (e) => setForm({ ...form, [k]: e.target.value });

    const submit = (e) => {
        e.preventDefault();
        router.get('/flights', form, { preserveState: true, preserveScroll: true });
    };

    const select = (solution) => {
        router.post('/flights/select', {
            solution,
            criteria: {
                origin: form.origin, destination: form.destination,
                depart: form.depart, returnDate: form.returnDate,
                adults: Number(form.adults) || 1, children: 0, infants: 0,
                cabinClass: '', currency: solution.currency || 'PKR',
            },
        });
    };

    const solutions = results?.data?.solutions ?? results?.solutions ?? [];

    return (
        <PublicLayout title="Search flights">
            <Head title="Flights" />

            <form onSubmit={submit} className="card grid grid-cols-1 gap-3 sm:grid-cols-6">
                <input required value={form.origin} onChange={set('origin')} placeholder="From (IATA, e.g. LHE)" className="rounded-lg border-ink-200 text-sm uppercase sm:col-span-1" />
                <input required value={form.destination} onChange={set('destination')} placeholder="To (e.g. JED)" className="rounded-lg border-ink-200 text-sm uppercase sm:col-span-1" />
                <input required type="date" value={form.depart} onChange={set('depart')} className="rounded-lg border-ink-200 text-sm sm:col-span-1" />
                <input type="date" value={form.returnDate} onChange={set('returnDate')} className="rounded-lg border-ink-200 text-sm sm:col-span-1" />
                <input type="number" min="1" max="9" value={form.adults} onChange={set('adults')} className="rounded-lg border-ink-200 text-sm sm:col-span-1" />
                <button type="submit" className="btn-brand sm:col-span-1">Search</button>
            </form>

            <p className="mt-3 text-xs text-ink-400">Active provider: <span className="font-semibold">{provider}</span></p>

            {error && (
                <div className="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    {error}
                </div>
            )}

            {results && !error && (
                <div className="mt-6">
                    <h2 className="mb-3 text-lg font-semibold text-ink-900">
                        {solutions.length} result{solutions.length === 1 ? '' : 's'}
                    </h2>
                    {solutions.length === 0 ? (
                        <p className="text-sm text-ink-500">No flights matched your search.</p>
                    ) : (
                        <div className="space-y-3">
                            {solutions.slice(0, 20).map((s, i) => (
                                <div key={i} className="card flex items-center justify-between">
                                    <div>
                                        <p className="font-semibold text-ink-900">{s.platingCarrier || 'Flight'} · {s.fareType || 'Published'}</p>
                                        <p className="text-sm text-ink-500">{form.origin} → {form.destination}</p>
                                    </div>
                                    <div className="text-right">
                                        <p className="text-lg font-bold text-brand-700">{s.currency || ''} {s.adtFare ?? ''}</p>
                                        <button onClick={() => select(s)} className="btn-accent mt-1 !py-1.5 text-xs">Select</button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}
        </PublicLayout>
    );
}
