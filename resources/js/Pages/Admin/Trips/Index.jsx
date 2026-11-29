import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Input from '../../../Components/UI/Input';
import Select from '../../../Components/UI/Select';
import Badge from '../../../Components/UI/Badge';
import Modal from '../../../Components/UI/Modal';
import { Ban, CalendarClock, Edit2, Plus } from 'lucide-react';

const STATUS_TONES = {
    scheduled: 'brand',
    boarding: 'accent',
    departed: 'warning',
    arrived: 'success',
    cancelled: 'danger',
};

export default function TripsIndex({ trips, routes, buses, drivers, supervisors, filterDate }) {
    const [createOpen, setCreateOpen] = useState(false);
    const [editingTrip, setEditingTrip] = useState(null);

    const todayStr = new Date().toISOString().split('T')[0];

    const createForm = useForm({
        bus_route_id: routes[0]?.id || '',
        bus_id: buses[0]?.id || '',
        driver_id: drivers[0]?.id || '',
        supervisor_id: supervisors[0]?.id || '',
        departure_date: todayStr,
        departure_time: '09:00',
        price: routes[0]?.one_way_price || '',
        generate_for_3_days: true,
    });

    const editForm = useForm({
        bus_id: '',
        driver_id: '',
        supervisor_id: '',
        price: '',
        status: 'scheduled',
    });

    const handleRouteChange = (routeId) => {
        const selected = routes.find((r) => String(r.id) === String(routeId));
        createForm.setData({
            ...createForm.data,
            bus_route_id: routeId,
            price: selected ? selected.one_way_price : createForm.data.price,
        });
    };

    const submitCreate = (e) => {
        e.preventDefault();
        createForm.post('/admin/trips', {
            onSuccess: () => setCreateOpen(false),
        });
    };

    const openEdit = (trip) => {
        setEditingTrip(trip);
        editForm.setData({
            bus_id: trip.bus_id,
            driver_id: trip.driver_id || '',
            supervisor_id: trip.supervisor_id || '',
            price: trip.price,
            status: trip.status,
        });
    };

    const submitEdit = (e) => {
        e.preventDefault();
        editForm.put(`/admin/trips/${editingTrip.id}`, {
            onSuccess: () => setEditingTrip(null),
        });
    };

    return (
        <DashboardLayout title="جدول الرحلات">
            <Head title="جدول الرحلات" />

            <Card
                title="الرحلات المجدولة"
                subtitle="إدارة مواعيد القيام وتعيين السواق والمشرف لكل رحلة"
                noPadding
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <input
                            type="date"
                            value={filterDate}
                            onChange={(e) => router.get('/admin/trips', { date: e.target.value }, { preserveState: true })}
                            className="rounded-xl border border-line bg-surface px-3 py-2 text-xs font-semibold text-ink-700"
                        />
                        {filterDate && (
                            <Button variant="ghost" size="sm" onClick={() => router.get('/admin/trips')}>
                                الكل
                            </Button>
                        )}
                        <Button onClick={() => setCreateOpen(true)}>
                            <Plus className="h-4 w-4" />
                            <span>جدولة رحلة</span>
                        </Button>
                    </div>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">الرحلة</th>
                                <th className="py-3 px-4 text-right font-bold">الميعاد</th>
                                <th className="py-3 px-4 text-right font-bold">الأتوبيس والمقاعد</th>
                                <th className="py-3 px-4 text-right font-bold">السواق والمشرف</th>
                                <th className="py-3 px-4 text-right font-bold">السعر</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {trips.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="py-8 text-center text-ink-400">
                                        مفيش رحلات مطابقة للبحث ده.
                                    </td>
                                </tr>
                            ) : (
                                trips.map((trip) => (
                                    <tr key={trip.id} className="hover:bg-muted/60">
                                        <td className="py-3.5 px-4">
                                            <p className="font-bold text-ink-900">
                                                {trip.from_city} ({trip.from_code}) - {trip.to_city} ({trip.to_code})
                                            </p>
                                            <p className="text-xs text-ink-400 font-mono">{trip.trip_code}</p>
                                        </td>
                                        <td className="py-3.5 px-4">
                                            <p className="font-semibold text-ink-900 inline-flex items-center gap-1">
                                                <CalendarClock className="h-3.5 w-3.5 text-brand-600" />
                                                {trip.departure_time} - {trip.arrival_time}
                                            </p>
                                            <p className="text-xs text-ink-500">{trip.departure_date_formatted}</p>
                                        </td>
                                        <td className="py-3.5 px-4">
                                            <p className="font-semibold text-ink-800">{trip.bus_name}</p>
                                            <p className="text-xs text-ink-500">
                                                {trip.booked_seats} / {trip.total_seats} محجوز
                                            </p>
                                        </td>
                                        <td className="py-3.5 px-4 text-xs">
                                            <p className="text-ink-800">السواق: {trip.driver_name}</p>
                                            <p className="text-ink-500">المشرف: {trip.supervisor_name}</p>
                                        </td>
                                        <td className="py-3.5 px-4 font-extrabold text-brand-700">{trip.price} ج.م</td>
                                        <td className="py-3.5 px-4">
                                            <Badge tone={STATUS_TONES[trip.status] || 'neutral'}>
                                                {trip.status_label}
                                            </Badge>
                                        </td>
                                        <td className="py-3.5 px-4">
                                            <div className="flex items-center gap-2">
                                                <Button size="sm" variant="outline" onClick={() => openEdit(trip)}>
                                                    <Edit2 className="h-3.5 w-3.5" />
                                                    <span>تعديل</span>
                                                </Button>
                                                {trip.status !== 'cancelled' && (
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() => router.patch(`/admin/trips/${trip.id}/cancel`)}
                                                    >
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

            <Modal open={createOpen} onClose={() => setCreateOpen(false)} title="جدولة رحلة جديدة" maxWidth="max-w-xl">
                <form onSubmit={submitCreate} className="space-y-4">
                    <Select
                        label="خط السير"
                        value={createForm.data.bus_route_id}
                        onChange={(e) => handleRouteChange(e.target.value)}
                        error={createForm.errors.bus_route_id}
                    >
                        {routes.map((r) => (
                            <option key={r.id} value={r.id}>{r.label} ({r.one_way_price} ج.م)</option>
                        ))}
                    </Select>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <Select
                            label="الأتوبيس"
                            value={createForm.data.bus_id}
                            onChange={(e) => createForm.setData('bus_id', e.target.value)}
                            error={createForm.errors.bus_id}
                        >
                            {buses.map((b) => (
                                <option key={b.id} value={b.id}>{b.name} ({b.total_seats} مقعد)</option>
                            ))}
                        </Select>
                        <Input
                            label="سعر التذكرة (ج.م)"
                            type="number"
                            value={createForm.data.price}
                            onChange={(e) => createForm.setData('price', e.target.value)}
                            error={createForm.errors.price}
                        />
                        <Select
                            label="السواق"
                            value={createForm.data.driver_id}
                            onChange={(e) => createForm.setData('driver_id', e.target.value)}
                        >
                            <option value="">بدون تعيين حالياً</option>
                            {drivers.map((d) => (
                                <option key={d.id} value={d.id}>{d.name}</option>
                            ))}
                        </Select>
                        <Select
                            label="المشرف"
                            value={createForm.data.supervisor_id}
                            onChange={(e) => createForm.setData('supervisor_id', e.target.value)}
                        >
                            <option value="">بدون تعيين حالياً</option>
                            {supervisors.map((s) => (
                                <option key={s.id} value={s.id}>{s.name}</option>
                            ))}
                        </Select>
                        <Input
                            label="تاريخ البداية"
                            type="date"
                            value={createForm.data.departure_date}
                            onChange={(e) => createForm.setData('departure_date', e.target.value)}
                            error={createForm.errors.departure_date}
                        />
                        <Input
                            label="ساعة القيام"
                            type="time"
                            value={createForm.data.departure_time}
                            onChange={(e) => createForm.setData('departure_time', e.target.value)}
                            error={createForm.errors.departure_time}
                        />
                    </div>

                    <label className="flex items-center gap-2 text-xs font-semibold text-ink-700 cursor-pointer bg-brand-50 border border-brand-200 rounded-xl p-3">
                        <input
                            type="checkbox"
                            checked={createForm.data.generate_for_3_days}
                            onChange={(e) => createForm.setData('generate_for_3_days', e.target.checked)}
                            className="rounded border-line text-brand-600"
                        />
                        <span>كرر نفس الرحلة تلقائياً للـ 3 أيام (تاريخ البداية + يومين بعده)</span>
                    </label>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setCreateOpen(false)}>إلغاء</Button>
                        <Button type="submit" disabled={createForm.processing}>حفظ الرحلة</Button>
                    </div>
                </form>
            </Modal>

            <Modal open={Boolean(editingTrip)} onClose={() => setEditingTrip(null)} title="تعديل بيانات الرحلة">
                <form onSubmit={submitEdit} className="space-y-4">
                    <Select
                        label="الأتوبيس"
                        value={editForm.data.bus_id}
                        onChange={(e) => editForm.setData('bus_id', e.target.value)}
                    >
                        {buses.map((b) => (
                            <option key={b.id} value={b.id}>{b.name}</option>
                        ))}
                    </Select>
                    <Select
                        label="السواق"
                        value={editForm.data.driver_id}
                        onChange={(e) => editForm.setData('driver_id', e.target.value)}
                    >
                        <option value="">بدون سواق</option>
                        {drivers.map((d) => (
                            <option key={d.id} value={d.id}>{d.name}</option>
                        ))}
                    </Select>
                    <Select
                        label="المشرف"
                        value={editForm.data.supervisor_id}
                        onChange={(e) => editForm.setData('supervisor_id', e.target.value)}
                    >
                        <option value="">بدون مشرف</option>
                        {supervisors.map((s) => (
                            <option key={s.id} value={s.id}>{s.name}</option>
                        ))}
                    </Select>
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="السعر (ج.م)"
                            type="number"
                            value={editForm.data.price}
                            onChange={(e) => editForm.setData('price', e.target.value)}
                        />
                        <Select
                            label="حالة الرحلة"
                            value={editForm.data.status}
                            onChange={(e) => editForm.setData('status', e.target.value)}
                        >
                            <option value="scheduled">مجدولة</option>
                            <option value="boarding">جاري الصعود</option>
                            <option value="departed">اتحركت</option>
                            <option value="arrived">وصلت بالسلامة</option>
                            <option value="cancelled">ملغية</option>
                        </Select>
                    </div>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setEditingTrip(null)}>إلغاء</Button>
                        <Button type="submit" disabled={editForm.processing}>تحديث</Button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
