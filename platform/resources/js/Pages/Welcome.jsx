import { Head, Link } from '@inertiajs/react';

const MODULES = [
    { key: 'flights', title: 'Flights', desc: 'Live fares & instant PNR/ticketing', icon: '✈️' },
    { key: 'hotels', title: 'Hotels', desc: 'Search thousands of stays worldwide', icon: '🏨' },
    { key: 'cars', title: 'Car Rental', desc: 'Compare vehicles & vendors', icon: '🚗' },
    { key: 'tours', title: 'Tour Packages', desc: 'Curated trips & departures', icon: '🧭' },
    { key: 'hajj', title: 'Hajj · Umrah · Ziyarah', desc: 'Managed pilgrim packages', icon: '🕋' },
    { key: 'visa', title: 'Visa Services', desc: 'Apply, upload & track online', icon: '🛂' },
];

function Logo() {
    return (
        <div className="flex items-center gap-2">
            <div className="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 font-bold text-white">T</div>
            <span className="text-lg font-bold tracking-tight text-ink-900">Travel Platform</span>
        </div>
    );
}

export default function Welcome({ auth }) {
    return (
        <>
            <Head title="Travel Platform — Flights, Hotels, Tours, Hajj & Visa" />
            <div className="min-h-screen bg-ink-50 font-sans">
                {/* Nav */}
                <header className="sticky top-0 z-20 border-b border-ink-100 bg-white/80 backdrop-blur">
                    <nav className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
                        <Logo />
                        <div className="hidden items-center gap-6 text-sm font-medium text-ink-600 md:flex">
                            {MODULES.map((m) => (
                                <a key={m.key} href={`#${m.key}`} className="hover:text-brand-600">{m.title.split(' ')[0]}</a>
                            ))}
                        </div>
                        <div className="flex items-center gap-3">
                            {auth?.user ? (
                                <Link href="/dashboard" className="btn-brand">Dashboard</Link>
                            ) : (
                                <>
                                    <Link href="/login" className="text-sm font-semibold text-ink-700 hover:text-brand-600">Log in</Link>
                                    <Link href="/register" className="btn-brand">Sign up</Link>
                                </>
                            )}
                        </div>
                    </nav>
                </header>

                {/* Hero */}
                <section className="relative overflow-hidden">
                    <div className="absolute inset-0 bg-gradient-to-br from-brand-700 via-brand-600 to-ink-900" />
                    <div className="relative mx-auto max-w-7xl px-6 py-24 text-center text-white">
                        <span className="inline-block rounded-full bg-white/10 px-4 py-1 text-xs font-semibold uppercase tracking-wide text-accent-300">
                            One platform · every journey
                        </span>
                        <h1 className="mx-auto mt-6 max-w-3xl text-4xl font-extrabold leading-tight sm:text-5xl">
                            Book flights, hotels, tours, Hajj &amp; Umrah, and visas — in one place.
                        </h1>
                        <p className="mx-auto mt-5 max-w-2xl text-lg text-brand-50/90">
                            Live search, secure payments (JazzCash, Easypaisa, Safepay, NayaPay), document uploads
                            and real-time application tracking.
                        </p>
                        <div className="mt-8 flex flex-wrap items-center justify-center gap-4">
                            <a href="#flights" className="btn-accent">Start searching</a>
                            <Link href="/register" className="rounded-lg border border-white/30 px-5 py-2.5 text-sm font-semibold text-white hover:bg-white/10">
                                Create an account
                            </Link>
                        </div>

                        {/* Search widget */}
                        <div className="mx-auto mt-12 max-w-4xl rounded-2xl bg-white p-4 text-left shadow-xl">
                            <div className="flex gap-2 border-b border-ink-100 pb-3 text-sm font-semibold text-ink-600">
                                <span className="rounded-md bg-brand-50 px-3 py-1 text-brand-700">Flights</span>
                                <span className="px-3 py-1">Hotels</span>
                                <span className="px-3 py-1">Cars</span>
                            </div>
                            <div className="grid grid-cols-1 gap-3 pt-4 sm:grid-cols-4">
                                <input className="rounded-lg border-ink-200 text-sm" placeholder="From (e.g. LHE)" />
                                <input className="rounded-lg border-ink-200 text-sm" placeholder="To (e.g. JED)" />
                                <input type="date" className="rounded-lg border-ink-200 text-sm" />
                                <button className="btn-brand">Search</button>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Modules */}
                <section className="mx-auto max-w-7xl px-6 py-20">
                    <h2 className="text-center text-3xl font-bold text-ink-900">Everything your agency offers</h2>
                    <p className="mt-3 text-center text-ink-600">Six integrated modules, one unified booking & payment system.</p>
                    <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {MODULES.map((m) => (
                            <div key={m.key} id={m.key} className="card transition hover:-translate-y-1 hover:shadow-md">
                                <div className="mb-4 grid h-12 w-12 place-items-center rounded-xl bg-brand-50 text-2xl">{m.icon}</div>
                                <h3 className="text-lg font-semibold text-ink-900">{m.title}</h3>
                                <p className="mt-1 text-sm text-ink-600">{m.desc}</p>
                                <Link href="/register" className="mt-4 inline-block text-sm font-semibold text-brand-600 hover:text-brand-700">
                                    Explore →
                                </Link>
                            </div>
                        ))}
                    </div>
                </section>

                {/* Footer */}
                <footer className="border-t border-ink-100 bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-6 py-8 text-sm text-ink-500 sm:flex-row">
                        <Logo />
                        <p>© {new Date().getFullYear()} Travel Platform. All rights reserved.</p>
                        <div className="flex gap-4">
                            <Link href="/login" className="hover:text-brand-600">Log in</Link>
                            <a href="/admin" className="hover:text-brand-600">Admin</a>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
