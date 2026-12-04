import { Link, usePage } from '@inertiajs/react';

const NAV = [
    { label: 'Flights', href: '/flights' },
    { label: 'Hotels', href: '/hotels' },
    { label: 'Tours', href: '/tours' },
    { label: 'Hajj & Umrah', href: '/packages' },
    { label: 'Visa', href: '/visa' },
];

export default function PublicLayout({ children, title }) {
    const { auth } = usePage().props;

    return (
        <div className="min-h-screen bg-ink-50 font-sans text-ink-800">
            <header className="sticky top-0 z-20 border-b border-ink-100 bg-white/90 backdrop-blur">
                <nav className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
                    <Link href="/" className="flex items-center gap-2">
                        <span className="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 font-bold text-white">T</span>
                        <span className="text-lg font-bold tracking-tight text-ink-900">Travel Platform</span>
                    </Link>
                    <div className="hidden items-center gap-6 text-sm font-medium text-ink-600 md:flex">
                        {NAV.map((n) => (
                            <Link key={n.href} href={n.href} className="hover:text-brand-600">{n.label}</Link>
                        ))}
                    </div>
                    <div className="flex items-center gap-3">
                        {auth?.user ? (
                            <>
                                <Link href="/dashboard/bookings" className="text-sm font-semibold text-ink-700 hover:text-brand-600">My bookings</Link>
                                <Link href="/dashboard" className="btn-brand">Dashboard</Link>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="text-sm font-semibold text-ink-700 hover:text-brand-600">Log in</Link>
                                <Link href="/register" className="btn-brand">Sign up</Link>
                            </>
                        )}
                    </div>
                </nav>
            </header>

            {title && (
                <div className="border-b border-ink-100 bg-white">
                    <div className="mx-auto max-w-7xl px-6 py-8">
                        <h1 className="text-2xl font-bold text-ink-900">{title}</h1>
                    </div>
                </div>
            )}

            <main className="mx-auto max-w-7xl px-6 py-10">{children}</main>

            <footer className="border-t border-ink-100 bg-white">
                <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-6 py-8 text-sm text-ink-500 sm:flex-row">
                    <p>© {new Date().getFullYear()} Travel Platform</p>
                    <div className="flex gap-4">
                        {NAV.map((n) => <Link key={n.href} href={n.href} className="hover:text-brand-600">{n.label}</Link>)}
                    </div>
                </div>
            </footer>
        </div>
    );
}
