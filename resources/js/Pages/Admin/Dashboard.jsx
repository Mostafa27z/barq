import React from 'react';
import { Head, Link } from '@inertiajs/react';
import DashboardLayout from '../../Layouts/DashboardLayout';
import StatCard from '../../Components/UI/StatCard';
import Card from '../../Components/UI/Card';
import Badge from '../../Components/UI/Badge';
import Button from '../../Components/UI/Button';
import { Bus, CalendarClock, MapPin, Ticket, Wallet, ArrowLeft } from 'lucide-react';

const TRIP_STATUS_TONES = {
    scheduled: 'brand',
    boarding: 'accent',
    departed: 'warning',
    arrived: 'success',
    cancelled: 'danger',
};

export default function Dashboard({ stats, upcomingTrips, recentBookings }) {
    return (
        <DashboardLayout title="لوحة تحكم الإدارة">
            <Head title="لوحة تحكم الإدارة" />

            <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <StatCard
                    title="رحلات النهارده"
                    value={stats.today_trips}
                    subtitle={`إجمالي 3 أيام: ${stats.window_trips} رحلة`}
                    icon={CalendarClock}
                />
                <StatCard
                    title="إجمالي التذاكر المحجوزة"
                    value={stats.active_tickets}
                    subtitle={`${stats.confirmed_bookings} حجز مؤكد`}
                    icon={Ticket}
                    tone="accent"
                />
                <StatCard
                    title="المدن والأتوبيسات النشطة"
                    value={`${stats.active_cities} / ${stats.active_buses}`}
                    subtitle="محافظة متاحة / أتوبيس شغال"
                    icon={MapPin}
                />
                <StatCard
                    title="إيرادات الحجوزات"
                    value={`${stats.total_revenue.toLocaleString()} ج.م`}
                    subtitle="شامل الدفع الإلكتروني والنقدي"
                    icon={Wallet}
                    tone="accent"
                />
            </div>

            <div className="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <Card
                    title="الرحلات القادمة (خلال 3 أيام)"
                    subtitle="متابعة فورية لنسبة الإشغال والطاقم"
                    className="xl:col-span-2"
                    noPadding
                    actions={
                        <Link href="/admin/trips">
                            <Button variant="secondary" size="sm">
                                <span>إدارة كل الرحلات</span>
                                <ArrowLeft className="h-3.5 w-3.5" />
                            </Button>
                        </Link>
                    }
                >
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                                <tr>
                                    <th className="py-3 px-4 text-right font-bold">الرحلة</th>
                                    <th className="py-3 px-4 text-right font-bold">الميعاد</th>
                                    <th className="py-3 px-4 text-right font-bold">الأتوبيس والإشغال</th>
                                    <th className="py-3 px-4 text-right font-bold">الطاقم</th>
                                    <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-line">
                                {upcomingTrips.length === 0 ? (
                                    <tr>
                                        <td colSpan="5" className="py-8 text-center text-ink-400">
                                            مفيش رحلات مجدولة في الـ 3 أيام الجايين.
                                        </td>
                                    </tr>
                                ) : (
                                    upcomingTrips.map((trip) => (
                                        <tr key={trip.id} className="hover:bg-muted/60">
                                            <td className="py-3 px-4">
                                                <p className="font-bold text-ink-900">
                                                    {trip.from_city} ({trip.from_code}) - {trip.to_city} ({trip.to_code})
                                                </p>
                                                <p className="text-xs text-ink-400">{trip.trip_code}</p>
                                            </td>
                                            <td className="py-3 px-4">
                                                <p className="font-semibold text-ink-900">{trip.departure_time}</p>
                                                <p className="text-xs text-ink-500">{trip.departure_date}</p>
                                            </td>
                                            <td className="py-3 px-4">
                                                <p className="font-semibold text-ink-700 inline-flex items-center gap-1">
                                                    <Bus className="h-3.5 w-3.5 text-brand-600" />
                                                    {trip.bus_name}
                                                </p>
                                                <p className="text-xs text-ink-500">
                                                    محجوز {trip.booked_seats} من {trip.total_seats}
                                                </p>
                                            </td>
                                            <td className="py-3 px-4 text-xs text-ink-700">
                                                <p>السواق: {trip.driver_name}</p>
                                                <p className="text-ink-500">المشرف: {trip.supervisor_name}</p>
                                            </td>
                                            <td className="py-3 px-4">
                                                <Badge tone={TRIP_STATUS_TONES[trip.status] || 'neutral'}>
                                                    {trip.status_label}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card
                    title="أحدث الحجوزات"
                    subtitle="آخر التذاكر المؤكدة على السيستم"
                    actions={
                        <Link href="/admin/bookings">
                            <Button variant="ghost" size="sm">عرض الكل</Button>
                        </Link>
                    }
                >
                    <div className="space-y-3">
                        {recentBookings.length === 0 ? (
                            <p className="text-sm text-ink-400 text-center py-6">مفيش حجوزات لسه.</p>
                        ) : (
                            recentBookings.map((b) => (
                                <div key={b.id} className="p-3 rounded-xl bg-muted border border-line flex items-center justify-between gap-2">
                                    <div className="min-w-0">
                                        <p className="text-sm font-bold text-ink-900 truncate">{b.passenger_name}</p>
                                        <p className="text-xs text-ink-500 truncate">{b.route_label}</p>
                                        <p className="text-[11px] text-ink-400 mt-0.5">
                                            {b.booking_reference} | {b.trip_type_label} ({b.seats_count})
                                        </p>
                                    </div>
                                    <div className="text-left shrink-0">
                                        <p className="text-sm font-extrabold text-brand-700">{b.total_amount} ج.م</p>
                                        <Badge tone={b.status === 'confirmed' ? 'success' : 'danger'}>
                                            {b.status_label}
                                        </Badge>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </Card>
            </div>
        </DashboardLayout>
    );
}
