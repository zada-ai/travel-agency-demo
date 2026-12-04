import PublicLayout from '@/Layouts/PublicLayout';
import { Head, useForm } from '@inertiajs/react';

const blankPax = (type) => ({
    type, firstName: '', lastName: '', gender: 'M', dob: '',
    nationality: 'PK', passportNumber: '', passportExpiry: '',
});

function buildPassengers(criteria) {
    const list = [];
    for (let i = 0; i < (Number(criteria.adults) || 1); i++) list.push(blankPax('ADT'));
    for (let i = 0; i < (Number(criteria.children) || 0); i++) list.push(blankPax('CHD'));
    for (let i = 0; i < (Number(criteria.infants) || 0); i++) list.push(blankPax('INF'));
    return list;
}

const TYPE_LABEL = { ADT: 'Adult', CHD: 'Child', INF: 'Infant' };

export default function FlightBook({ solution, criteria }) {
    const { data, setData, post, processing, errors } = useForm({
        passengers: buildPassengers(criteria),
        contact: { name: '', email: '', phone: '' },
    });

    const setPax = (idx, key, value) => {
        const next = data.passengers.map((p, i) => (i === idx ? { ...p, [key]: value } : p));
        setData('passengers', next);
    };

    const submit = (e) => {
        e.preventDefault();
        post('/flights/book');
    };

    const fare = Number(solution.adtFare ?? 0) + Number(solution.adtTax ?? 0);

    return (
        <PublicLayout title="Passenger details">
            <Head title="Flight booking" />

            <div className="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <form onSubmit={submit} className="space-y-6 lg:col-span-2">
                    {data.passengers.map((p, idx) => (
                        <div key={idx} className="card">
                            <h3 className="mb-4 flex items-center gap-2 text-base font-semibold text-ink-900">
                                <span className="rounded bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{TYPE_LABEL[p.type]}</span>
                                Passenger {idx + 1}
                            </h3>
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <input required placeholder="First name" value={p.firstName} onChange={(e) => setPax(idx, 'firstName', e.target.value)} className="rounded-lg border-ink-200 text-sm" />
                                <input required placeholder="Last name" value={p.lastName} onChange={(e) => setPax(idx, 'lastName', e.target.value)} className="rounded-lg border-ink-200 text-sm" />
                                <select value={p.gender} onChange={(e) => setPax(idx, 'gender', e.target.value)} className="rounded-lg border-ink-200 text-sm">
                                    <option value="M">Male</option>
                                    <option value="F">Female</option>
                                </select>
                                <label className="text-sm text-ink-500">Date of birth
                                    <input required type="date" value={p.dob} onChange={(e) => setPax(idx, 'dob', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" />
                                </label>
                                <input placeholder="Nationality (e.g. PK)" value={p.nationality} onChange={(e) => setPax(idx, 'nationality', e.target.value.toUpperCase())} maxLength={3} className="rounded-lg border-ink-200 text-sm uppercase" />
                                <input placeholder="Passport number" value={p.passportNumber} onChange={(e) => setPax(idx, 'passportNumber', e.target.value)} className="rounded-lg border-ink-200 text-sm" />
                                <label className="text-sm text-ink-500 sm:col-span-2">Passport expiry
                                    <input type="date" value={p.passportExpiry} onChange={(e) => setPax(idx, 'passportExpiry', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" />
                                </label>
                            </div>
                        </div>
                    ))}

                    <div className="card">
                        <h3 className="mb-4 text-base font-semibold text-ink-900">Contact details</h3>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <input required placeholder="Full name" value={data.contact.name} onChange={(e) => setData('contact', { ...data.contact, name: e.target.value })} className="rounded-lg border-ink-200 text-sm" />
                            <input required type="email" placeholder="Email" value={data.contact.email} onChange={(e) => setData('contact', { ...data.contact, email: e.target.value })} className="rounded-lg border-ink-200 text-sm" />
                            <input required placeholder="Phone" value={data.contact.phone} onChange={(e) => setData('contact', { ...data.contact, phone: e.target.value })} className="rounded-lg border-ink-200 text-sm" />
                        </div>
                    </div>

                    {Object.keys(errors).length > 0 && (
                        <div className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            Please check the highlighted fields and try again.
                        </div>
                    )}

                    <button disabled={processing} className="btn-brand w-full">
                        {processing ? 'Holding…' : 'Continue to payment'}
                    </button>
                </form>

                <div className="card h-fit">
                    <h3 className="text-sm font-semibold uppercase tracking-wide text-ink-400">Your flight</h3>
                    <p className="mt-3 text-lg font-bold text-ink-900">{criteria.origin} → {criteria.destination}</p>
                    <p className="text-sm text-ink-500">{criteria.depart}{criteria.returnDate ? ` · return ${criteria.returnDate}` : ''}</p>
                    <p className="mt-2 text-sm text-ink-600">{solution.platingCarrier || 'Flight'} · {solution.fareType || 'Published'}</p>
                    <dl className="mt-4 space-y-1 text-sm">
                        <div className="flex justify-between"><dt className="text-ink-500">Adults</dt><dd>{criteria.adults || 1}</dd></div>
                        {Number(criteria.children) > 0 && <div className="flex justify-between"><dt className="text-ink-500">Children</dt><dd>{criteria.children}</dd></div>}
                        {Number(criteria.infants) > 0 && <div className="flex justify-between"><dt className="text-ink-500">Infants</dt><dd>{criteria.infants}</dd></div>}
                    </dl>
                    <div className="mt-4 flex justify-between border-t border-ink-100 pt-4">
                        <span className="font-semibold text-ink-900">From</span>
                        <span className="text-lg font-bold text-brand-700">{solution.currency || 'PKR'} {fare.toFixed(2)}</span>
                    </div>
                    <p className="mt-2 text-xs text-ink-400">Final total is confirmed on the next step. Ticketing is issued after payment clears.</p>
                </div>
            </div>
        </PublicLayout>
    );
}
