import PublicLayout from '@/Layouts/PublicLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

// RapidAPI/Zilyo result shapes vary; pull the hotel list out defensively.
function extractHotels(results) {
    if (!results) return [];
    const candidates = [results.result, results.results, results.data, results.hotels, results];
    for (const c of candidates) {
        if (Array.isArray(c)) return c;
        if (c && Array.isArray(c.hotels)) return c.hotels;
    }
    return [];
}

const field = (h, keys, fallback = '') => {
    for (const k of keys) {
        if (h?.[k] !== undefined && h[k] !== null && h[k] !== '') return h[k];
    }
    return fallback;
};

export default function HotelsIndex({ provider, criteria = {}, results, error }) {
    const [form, setForm] = useState({
        location: criteria.location || '',
        check_in: criteria.check_in || '',
        check_out: criteria.check_out || '',
        adults: criteria.adults || 2,
    });

    const set = (k) => (e) => setForm({ ...form, [k]: e.target.value });

    const submit = (e) => {
        e.preventDefault();
        router.get('/hotels', form, { preserveState: true, preserveScroll: true });
    };

    const hotels = extractHotels(results);

    return (
        <PublicLayout title="Search hotels">
            <Head title="Hotels" />

            <form onSubmit={submit} className="card grid grid-cols-1 gap-3 sm:grid-cols-5">
                <input required value={form.location} onChange={set('location')} placeholder="City or hotel" className="rounded-lg border-ink-200 text-sm sm:col-span-2" />
                <input required type="date" value={form.check_in} onChange={set('check_in')} className="rounded-lg border-ink-200 text-sm" />
                <input required type="date" value={form.check_out} onChange={set('check_out')} className="rounded-lg border-ink-200 text-sm" />
                <button type="submit" className="btn-brand">Search</button>
            </form>

            <p className="mt-3 text-xs text-ink-400">Active provider: <span className="font-semibold">{provider}</span></p>

            <div className="mt-3 rounded-lg border border-brand-100 bg-brand-50 p-3 text-xs text-brand-800">
                Hotels are search-only right now — the live provider does not support instant online booking.
                Found something you like? <a href="/visa" className="font-semibold underline">Contact us</a> and our team will book it for you.
            </div>

            {error && (
                <div className="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{error}</div>
            )}

            {results && !error && (
                <div className="mt-6">
                    <h2 className="mb-3 text-lg font-semibold text-ink-900">
                        {hotels.length} propert{hotels.length === 1 ? 'y' : 'ies'} found
                    </h2>
                    {hotels.length === 0 ? (
                        <p className="text-sm text-ink-500">No hotels matched your search.</p>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {hotels.slice(0, 24).map((h, i) => {
                                const name = field(h, ['name', 'hotelName', 'title'], 'Hotel');
                                const location = field(h, ['address', 'location', 'city', 'neighbourhood']);
                                const price = field(h, ['price', 'lowestPrice', 'minPrice', 'rate']);
                                const currency = field(h, ['currency', 'currencyCode'], '');
                                const rating = field(h, ['starRating', 'stars', 'rating']);
                                const thumb = field(h, ['thumbnail', 'image', 'imageUrl', 'photo']);
                                return (
                                    <div key={i} className="card overflow-hidden !p-0">
                                        {thumb
                                            ? <img src={thumb} alt={name} className="h-40 w-full object-cover" />
                                            : <div className="flex h-40 w-full items-center justify-center bg-ink-100 text-ink-400">No image</div>}
                                        <div className="p-4">
                                            <h3 className="truncate font-semibold text-ink-900">{name}</h3>
                                            {location && <p className="truncate text-sm text-ink-500">{typeof location === 'string' ? location : ''}</p>}
                                            <div className="mt-3 flex items-center justify-between">
                                                {rating ? <span className="text-sm text-amber-500">{'★'.repeat(Math.round(Number(rating)) || 0)}</span> : <span />}
                                                {price ? <span className="font-bold text-brand-700">{currency} {price}</span> : <span className="text-xs text-ink-400">On request</span>}
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            )}
        </PublicLayout>
    );
}
