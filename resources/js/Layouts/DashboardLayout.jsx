import React, { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    Bus,
    CalendarClock,
    CheckCircle2,
    LayoutDashboard,
    LogOut,
    MapPin,
    Menu,
    Route as RouteIcon,
    Ticket,
    Users,
    AlertCircle,
    X,
    ClipboardList,
    Megaphone,
} from 'lucide-react';

export default function DashboardLayout({ title, children }) {
    const { auth, flash, appName } = usePage().props;
    const user = auth?.user;
    const currentUrl = usePage().url;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    const navItems = [];

    if (user?.role === 'admin') {
        navItems.push(
            { label: 'لوحة التحكم', href: '/admin/dashboard', icon: LayoutDashboard },
            { label: 'شباك حجز التذاكر', href: '/cs/booking', icon: Ticket },
            { label: 'كل الحجوزات', href: '/admin/bookings', icon: ClipboardList },
            { label: 'المحافظات والمدن', href: '/admin/cities', icon: MapPin },
            { label: 'أسطول الأتوبيسات', href: '/admin/buses', icon: Bus },
            { label: 'خطوط السير والأسعار', href: '/admin/routes', icon: RouteIcon },
            { label: 'جدول الرحلات', href: '/admin/trips', icon: CalendarClock },
            { label: 'إعلانات التطبيق', href: '/admin/ads', icon: Megaphone },
            { label: 'المستخدمين والموظفين', href: '/admin/users', icon: Users },
        );
    } else if (user?.role === 'customer_service') {
        navItems.push(
            { label: 'حجز تذكرة جديدة', href: '/cs/booking', icon: Ticket },
            { label: 'سجل الحجوزات', href: '/cs/bookings', icon: ClipboardList },
        );
    } else if (user?.role === 'driver') {
        navItems.push(
            { label: 'جدول رحلاتي', href: '/driver/trips', icon: Bus },
        );
    }

    const handleLogout = () => {
        router.post('/logout');
    };

    const SidebarContent = () => (
        <div className="flex flex-col h-full bg-brand-800 text-white">
            <div className="flex items-center justify-between px-5 py-5 border-b border-brand-700">
                <div className="flex items-center gap-3">
                    <div className="h-10 w-10 rounded-xl bg-brand-600 flex items-center justify-center shadow-sm">
                        <Bus className="h-5 w-5 text-white" />
                    </div>
                    <div>
                        <h1 className="text-base font-extrabold leading-tight">{appName}</h1>
                        <p className="text-[11px] text-brand-200">{user?.role_label}</p>
                    </div>
                </div>
                <button
                    type="button"
                    onClick={() => setSidebarOpen(false)}
                    className="lg:hidden p-1.5 rounded-lg text-brand-200 hover:bg-brand-700"
                >
                    <X className="h-5 w-5" />
                </button>
            </div>

            <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                {navItems.map((item) => {
                    const Icon = item.icon;
                    const active = currentUrl.startsWith(item.href);
                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            onClick={() => setSidebarOpen(false)}
                            className={`flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition ${
                                active
                                    ? 'bg-brand-600 text-white shadow-sm'
                                    : 'text-brand-100 hover:bg-brand-700/70 hover:text-white'
                            }`}
                        >
                            <Icon className="h-4 w-4 shrink-0" />
                            <span>{item.label}</span>
                        </Link>
                    );
                })}
            </nav>

            <div className="p-4 border-t border-brand-700 space-y-3">
                <div className="bg-brand-900/50 rounded-xl p-3">
                    <p className="text-sm font-bold truncate">{user?.name}</p>
                    <p className="text-xs text-brand-200 mt-0.5" dir="ltr">
                        {user?.phone}
                    </p>
                </div>
                <button
                    type="button"
                    onClick={handleLogout}
                    className="w-full flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-brand-700 hover:bg-rose-600 text-sm font-semibold transition cursor-pointer"
                >
                    <LogOut className="h-4 w-4" />
                    <span>تسجيل الخروج</span>
                </button>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen bg-page flex">
            {/* Desktop Sidebar */}
            <aside className="hidden lg:block w-68 shrink-0 no-print">
                <div className="sticky top-0 h-screen">
                    <SidebarContent />
                </div>
            </aside>

            {/* Mobile Drawer */}
            {sidebarOpen && (
                <div className="fixed inset-0 z-50 lg:hidden flex no-print">
                    <div
                        className="fixed inset-0 bg-ink-900/50"
                        onClick={() => setSidebarOpen(false)}
                    />
                    <div className="relative w-72 max-w-[85vw] h-full z-10">
                        <SidebarContent />
                    </div>
                </div>
            )}

            {/* Main Content */}
            <div className="flex-1 flex flex-col min-w-0">
                <header className="sticky top-0 z-30 bg-surface/95 backdrop-blur-xs border-b border-line px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4 no-print">
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            className="lg:hidden p-2 rounded-xl border border-line text-ink-700 hover:bg-muted"
                        >
                            <Menu className="h-5 w-5" />
                        </button>
                        <h2 className="text-lg font-extrabold text-ink-900">{title}</h2>
                    </div>
                    <div className="text-xs font-semibold text-brand-700 bg-brand-50 border border-brand-200 px-3 py-1.5 rounded-full">
                        الحجز متاح لمدة 3 أيام فقط
                    </div>
                </header>

                <main className="flex-1 p-4 sm:p-6 space-y-5">
                    {flash?.success && (
                        <div className="flex items-center gap-2.5 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-semibold no-print">
                            <CheckCircle2 className="h-5 w-5 text-emerald-600 shrink-0" />
                            <span>{flash.success}</span>
                        </div>
                    )}

                    {flash?.error && (
                        <div className="flex items-center gap-2.5 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm font-semibold no-print">
                            <AlertCircle className="h-5 w-5 text-rose-600 shrink-0" />
                            <span>{flash.error}</span>
                        </div>
                    )}

                    {children}
                </main>
            </div>
        </div>
    );
}
