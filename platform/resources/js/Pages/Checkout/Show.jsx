import PublicLayout from '@/Layouts/PublicLayout';
import { Head, useForm, usePage } from '@inertiajs/react';

export default function CheckoutShow({ booking, walletBalance, gateways }) {
    const { props } = usePage();
    const flash = props.flash || {};
    const { data, setData, post, processing } = useForm({ gateway: 'wallet' });
    const submit = (e) => { e.preventDefault(); post(`/checkout/${booking.id}/pay`); };

    const walletTooLow = Number(walletBalance) < Number(booking.total);

    return (
        <PublicLayout title="Checkout">
            <Head title={`Checkout ${booking.reference}`} />

            {flash.success && <div className="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{flash.success}</div>}
            {flash.error && <div className="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{flash.error}</div>}

            <div className="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <form onSubmit={submit} className="card lg:col-span-2">
                    <h2 className="text-lg font-semibold text-ink-900">Choose a payment method</h2>
                    <div className="mt-4 space-y-2">
                        {gateways.map((g) => {
                            const disabled = g.key === 'wallet' && walletTooLow;
                            return (
                                <label key={g.key} className={`flex items-center justify-between rounded-lg border p-3 ${data.gateway === g.key ? 'border-brand-500 bg-brand-50' : 'border-ink-200'} ${disabled ? 'opacity-50' : 'cursor-pointer'}`}>
                                    <span className="flex items-center gap-3">
                                        <input type="radio" name="gateway" value={g.key} checked={data.gateway === g.key} disabled={disabled} onChange={(e) => setData('gateway', e.target.value)} className="text-brand-600" />
                                        <span className="font-medium text-ink-800">{g.label}</span>
                                    </span>
                                    {g.key === 'wallet' && <span className="text-xs text-ink-500">Balance: {booking.currency} {walletBalance}</span>}
                                </label>
                            );
                        })}
                    </div>
                    <button disabled={processing} className="btn-brand mt-6 w-full">{processing ? 'Processing…' : `Pay ${booking.currency} ${booking.total}`}</button>
                    <p className="mt-2 text-center text-xs text-ink-400">Online gateways require configured credentials; wallet & bank transfer always work.</p>
                </form>

                <div className="card h-fit">
                    <h3 className="text-sm font-semibold uppercase tracking-wide text-ink-400">Order summary</h3>
                    <dl className="mt-4 space-y-2 text-sm">
                        <div className="flex justify-between"><dt className="text-ink-500">Reference</dt><dd className="font-semibold">{booking.reference}</dd></div>
                        <div className="flex justify-between"><dt className="text-ink-500">Type</dt><dd className="font-semibold capitalize">{booking.type}</dd></div>
                        <div className="flex justify-between"><dt className="text-ink-500">Status</dt><dd className="font-semibold capitalize">{booking.payment_status}</dd></div>
                    </dl>
                    <div className="mt-4 flex justify-between border-t border-ink-100 pt-4">
                        <span className="font-semibold text-ink-900">Total</span>
                        <span className="text-xl font-bold text-brand-700">{booking.currency} {booking.total}</span>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
