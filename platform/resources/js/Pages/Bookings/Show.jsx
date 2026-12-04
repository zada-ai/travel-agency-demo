import PublicLayout from '@/Layouts/PublicLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';

const STATUS_BADGE = {
    uploaded: 'bg-amber-50 text-amber-700 border-amber-200',
    verified: 'bg-green-50 text-green-700 border-green-200',
    rejected: 'bg-red-50 text-red-700 border-red-200',
};

function DocumentsCard({ booking, documents, requiredDocuments }) {
    const { data, setData, post, processing, errors, reset } = useForm({ file: null, category: 'passport' });

    const categories = requiredDocuments.length
        ? requiredDocuments.map((d) => ({ value: d.key, label: d.label || d.key }))
        : [
              { value: 'passport', label: 'Passport' },
              { value: 'cnic', label: 'CNIC / ID' },
              { value: 'photo', label: 'Photograph' },
              { value: 'payment_proof', label: 'Payment proof' },
              { value: 'other', label: 'Other' },
          ];

    const submit = (e) => {
        e.preventDefault();
        post(`/bookings/${booking.id}/documents`, {
            forceFormData: true,
            onSuccess: () => reset('file'),
        });
    };

    const remove = (id) => {
        if (confirm('Remove this document?')) {
            router.delete(`/documents/${id}`, { preserveScroll: true });
        }
    };

    const uploadedKeys = new Set(documents.map((d) => d.category));

    return (
        <div className="card lg:col-span-2">
            <h2 className="text-lg font-semibold text-ink-900">Documents</h2>
            <p className="mt-1 text-sm text-ink-500">Upload the documents required to process your application. PDF, JPG or PNG, up to 8&nbsp;MB each.</p>

            {requiredDocuments.length > 0 && (
                <ul className="mt-4 space-y-1.5 text-sm">
                    {requiredDocuments.map((d) => (
                        <li key={d.key} className="flex items-center gap-2">
                            <span className={uploadedKeys.has(d.key) ? 'text-green-600' : 'text-ink-300'}>
                                {uploadedKeys.has(d.key) ? '✓' : '○'}
                            </span>
                            <span className="text-ink-700">{d.label || d.key}</span>
                            {d.required && !uploadedKeys.has(d.key) && (
                                <span className="text-xs font-medium text-amber-600">required</span>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {/* Uploaded list */}
            <div className="mt-5 space-y-2">
                {documents.length === 0 && <p className="text-sm text-ink-400">No documents uploaded yet.</p>}
                {documents.map((d) => (
                    <div key={d.id} className="flex items-center justify-between rounded-lg border border-ink-100 p-3 text-sm">
                        <div className="min-w-0">
                            <p className="truncate font-medium text-ink-800">{d.original_name}</p>
                            <p className="text-xs capitalize text-ink-400">{d.category.replace('_', ' ')} · {d.uploaded_at}</p>
                        </div>
                        <div className="flex items-center gap-2">
                            <span className={`rounded-full border px-2 py-0.5 text-xs font-medium capitalize ${STATUS_BADGE[d.status] || 'border-ink-200 text-ink-500'}`}>
                                {d.status}
                            </span>
                            <a href={`/documents/${d.id}/download`} className="text-brand-600 hover:underline">View</a>
                            {d.status !== 'verified' && (
                                <button onClick={() => remove(d.id)} className="text-red-500 hover:underline">Remove</button>
                            )}
                        </div>
                    </div>
                ))}
            </div>

            {/* Upload form */}
            <form onSubmit={submit} className="mt-5 flex flex-col gap-3 border-t border-ink-100 pt-5 sm:flex-row sm:items-end">
                <label className="flex-1">
                    <span className="mb-1 block text-xs font-medium text-ink-500">Document type</span>
                    <select
                        value={data.category}
                        onChange={(e) => setData('category', e.target.value)}
                        className="w-full rounded-lg border-ink-200 text-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                        {categories.map((c) => (
                            <option key={c.value} value={c.value}>{c.label}</option>
                        ))}
                    </select>
                </label>
                <label className="flex-1">
                    <span className="mb-1 block text-xs font-medium text-ink-500">File</span>
                    <input
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        onChange={(e) => setData('file', e.target.files[0])}
                        className="w-full text-sm text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-brand-700"
                    />
                </label>
                <button disabled={processing || !data.file} className="btn-brand whitespace-nowrap disabled:opacity-50">
                    {processing ? 'Uploading…' : 'Upload'}
                </button>
            </form>
            {(errors.file || errors.category) && (
                <p className="mt-2 text-sm text-red-600">{errors.file || errors.category}</p>
            )}
        </div>
    );
}

export default function BookingShow({ booking, documents = [], requiredDocuments = [], acceptsDocuments = false }) {
    const { props } = usePage();
    const flash = props.flash || {};

    return (
        <PublicLayout title={`Booking ${booking.reference}`}>
            <Head title={booking.reference} />

            {flash.success && <div className="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{flash.success}</div>}
            {flash.error && <div className="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{flash.error}</div>}

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div className="card lg:col-span-2">
                    <h2 className="text-lg font-semibold text-ink-900">Summary</h2>
                    <dl className="mt-4 grid grid-cols-2 gap-4 text-sm">
                        <div><dt className="text-ink-400">Reference</dt><dd className="font-semibold">{booking.reference}</dd></div>
                        <div><dt className="text-ink-400">Type</dt><dd className="font-semibold capitalize">{booking.booking_type}</dd></div>
                        <div><dt className="text-ink-400">Status</dt><dd className="font-semibold capitalize">{booking.status}</dd></div>
                        <div><dt className="text-ink-400">Payment</dt><dd className="font-semibold capitalize">{booking.payment_status}</dd></div>
                        <div><dt className="text-ink-400">Total</dt><dd className="font-semibold">{booking.currency} {booking.total_amount}</dd></div>
                    </dl>
                    <div className="mt-5 flex flex-wrap gap-2">
                        {booking.payment_status !== 'paid' && (
                            <a href={`/checkout/${booking.id}`} className="btn-brand text-sm">Complete payment</a>
                        )}
                        {['confirmed', 'completed'].includes(booking.status) && (
                            <a href={`/bookings/${booking.id}/voucher`} className="btn-accent text-sm">
                                {booking.booking_type === 'flight' ? 'Download e-ticket / voucher' : 'Download voucher (PDF)'}
                            </a>
                        )}
                    </div>
                </div>

                <div className="card">
                    <h2 className="text-lg font-semibold text-ink-900">Payments</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {(booking.payments ?? []).length === 0 && <li className="text-ink-400">No payments yet.</li>}
                        {(booking.payments ?? []).map((p) => (
                            <li key={p.id} className="flex justify-between border-b border-ink-100 pb-2">
                                <span className="capitalize">{p.gateway}</span>
                                <span className="font-semibold capitalize">{p.status}</span>
                            </li>
                        ))}
                    </ul>
                    {booking.invoice && (
                        <a href={`/invoices/${booking.invoice.id}/download`} className="btn-accent mt-4 block text-center text-sm">Download invoice (PDF)</a>
                    )}
                </div>

                {acceptsDocuments && (
                    <DocumentsCard booking={booking} documents={documents} requiredDocuments={requiredDocuments} />
                )}
            </div>
        </PublicLayout>
    );
}
