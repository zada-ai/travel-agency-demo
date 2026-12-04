import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function VisaShow({ visaType }) {
    const { auth } = usePage().props;
    const docs = visaType.required_documents ?? [];
    const { data, setData, post, processing, errors } = useForm({
        applicant_name: auth?.user?.name ?? '', passport_no: '', passport_expiry: '',
        travel_date: '', phone: '', email: auth?.user?.email ?? '',
    });
    const submit = (e) => { e.preventDefault(); post(`/visa/${visaType.slug}/apply`); };

    return (
        <PublicLayout title={visaType.name}>
            <Head title={visaType.name} />
            <div className="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <div className="lg:col-span-2 space-y-6">
                    <div className="card">
                        <h2 className="text-lg font-semibold text-ink-900">About</h2>
                        <p className="mt-2 whitespace-pre-line text-sm text-ink-600">{visaType.description}</p>
                        <div className="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                            <div><p className="text-ink-400">Country</p><p className="font-semibold">{visaType.country?.name}</p></div>
                            <div><p className="text-ink-400">Entry</p><p className="font-semibold capitalize">{visaType.entry_type}</p></div>
                            <div><p className="text-ink-400">Processing</p><p className="font-semibold">~{visaType.processing_days} days</p></div>
                        </div>
                    </div>
                    <div className="card">
                        <h2 className="text-lg font-semibold text-ink-900">Required documents</h2>
                        <ul className="mt-3 space-y-2 text-sm text-ink-600">
                            {docs.length === 0 ? <li className="text-ink-400">Will be listed during application.</li> :
                                docs.map((d, i) => (
                                    <li key={i} className="flex items-center gap-2">
                                        <span className="text-brand-600">✓</span>
                                        {d.label ?? d.key ?? d}{d.required === false && <span className="text-ink-400"> (optional)</span>}
                                    </li>
                                ))}
                        </ul>
                    </div>
                </div>
                <div className="space-y-4">
                    <div className="card">
                        <p className="text-sm text-ink-400">Fee</p>
                        <p className="text-3xl font-bold text-brand-700">{visaType.currency} {(Number(visaType.fee) + Number(visaType.service_fee || 0))}</p>

                        {auth?.user ? (
                            <form onSubmit={submit} className="mt-4 space-y-3">
                                <input value={data.applicant_name} onChange={(e) => setData('applicant_name', e.target.value)} placeholder="Applicant name" className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.passport_no} onChange={(e) => setData('passport_no', e.target.value)} placeholder="Passport no." className="w-full rounded-lg border-ink-200 text-sm" />
                                <label className="block text-xs text-ink-500">Passport expiry<input type="date" value={data.passport_expiry} onChange={(e) => setData('passport_expiry', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" /></label>
                                <label className="block text-xs text-ink-500">Travel date<input type="date" value={data.travel_date} onChange={(e) => setData('travel_date', e.target.value)} className="mt-1 w-full rounded-lg border-ink-200 text-sm" /></label>
                                <input value={data.phone} onChange={(e) => setData('phone', e.target.value)} placeholder="Phone" className="w-full rounded-lg border-ink-200 text-sm" />
                                <input value={data.email} onChange={(e) => setData('email', e.target.value)} placeholder="Email" className="w-full rounded-lg border-ink-200 text-sm" />
                                {Object.values(errors)[0] && <p className="text-xs text-red-600">{Object.values(errors)[0]}</p>}
                                <button disabled={processing} className="btn-brand w-full">{processing ? 'Submitting…' : 'Start application'}</button>
                                <p className="text-center text-xs text-ink-400">Upload documents & pay next · admin review follows</p>
                            </form>
                        ) : (
                            <Link href="/login" className="btn-brand mt-4 block text-center">Log in to apply</Link>
                        )}
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
