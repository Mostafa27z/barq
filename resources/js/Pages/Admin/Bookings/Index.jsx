import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Badge from '../../../Components/UI/Badge';
import TicketReceiptModal from '../../../Components/TicketReceiptModal';
import { Ban, Eye, Search } from 'lucide-react';

export default function BookingsIndex({ bookings, search }) {
    const [searchText, setSearchText] = useState(search || '');
    const [selectedBooking, setSelectedBooking] = useState(null);

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/admin/bookings', { search: searchText }, { preserveState: true });
    };

    const handleCancel = (booking) => {
        if (!window.confirm(`متأكد إنك عايز تلغي الحجز رقم ${booking.booking_reference}؟`)) return;
        router.post(`/admin/bookings/${booking.id}/cancel`);
    };

    return (
        <DashboardLayout title="متابعة الحجوزات">
            <Head title="كل الحجوزات" />

            <Card
                title="سجل حجوزات الشركة"
                subtitle="ابحث برقم الحجز أو رقم التذكرة أو موبايل الراكب"
                noPadding
                actions={
                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <div className="relative">
                            <Search className="h-4 w-4 text-ink-400 absolute right-3 top-2.5" />
                            <input
                                type="text"
                                value={searchText}
                                onChange={(e) => setSearchText(e.target.value)}
                                placeholder="رقم حجز / تذكرة / موبايل"
                                className="rounded-xl border border-line bg-surface pr-9 pl-3 py-2 text-xs text-ink-900 focus:outline-none focus:border-brand-600"
                            />
                        </div>
                        <Button type="submit" size="sm">بحث</Button>
                    </form>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">المرجع</th>
                                <th className="py-3 px-4 text-right font-bold">الراكب</th>
                                <th className="py-3 px-4 text-right font-bold">خط السير والنوع</th>
                                <th className="py-3 px-4 text-right font-bold">المقاعد</th>
                                <th className="py-3 px-4 text-right font-bold">الإجمالي</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {bookings.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="py-8 text-center text-ink-400">
                                        مفيش حجوزات مطابقة للبحث.
                                    </td>
                                </tr>
                            ) : (
                                bookings.map((b) => (
                                    <tr key={b.id} className="hover:bg-muted/60">
                                        <td className="py-3.5 px-4">
                                            <p className="font-mono font-bold text-ink-900">{b.booking_reference}</p>
                                            <p className="text-[11px] text-ink-400">{b.booked_by_name || b.booking_source}</p>
                                        </td>
                                        <td className="py-3.5 px-4">
                                            <p className="font-bold text-ink-900">{b.passenger_name}</p>
                                            <p className="text-xs text-ink-500 font-mono" dir="ltr">{b.passenger_phone}</p>
                                        </td>
                                        <td className="py-3.5 px-4">
                                            <p className="font-semibold text-ink-800">
                                                {b.outbound_trip?.from_city?.name} - {b.outbound_trip?.to_city?.name}
                                            </p>
                                            <Badge tone={b.trip_type === 'round_trip' ? 'accent' : 'brand'} className="mt-1">
                                                {b.trip_type_label}
                                            </Badge>
                                        </td>
                                        <td className="py-3.5 px-4 text-xs text-ink-700">
                                            {(b.tickets || []).map((t) => `${t.seat_no}`).join('، ')}
                                        </td>
                                        <td className="py-3.5 px-4 font-extrabold text-brand-700">{b.total_amount} ج.م</td>
                                        <td className="py-3.5 px-4">
                                            <Badge tone={b.status === 'confirmed' ? 'success' : 'danger'}>
                                                {b.status_label}
                                            </Badge>
                                        </td>
                                        <td className="py-3.5 px-4">
                                            <div className="flex items-center gap-2">
                                                <Button size="sm" variant="secondary" onClick={() => setSelectedBooking(b)}>
                                                    <Eye className="h-3.5 w-3.5" />
                                                    <span>التذاكر</span>
                                                </Button>
                                                {b.status === 'confirmed' && (
                                                    <Button size="sm" variant="ghost" onClick={() => handleCancel(b)}>
                                                        <Ban className="h-3.5 w-3.5 text-rose-600" />
                                                        <span className="text-rose-600">إلغاء</span>
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>

            <TicketReceiptModal
                open={Boolean(selectedBooking)}
                onClose={() => setSelectedBooking(null)}
                booking={selectedBooking}
            />
        </DashboardLayout>
    );
}
