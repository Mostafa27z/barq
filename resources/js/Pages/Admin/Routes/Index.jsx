import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Input from '../../../Components/UI/Input';
import Select from '../../../Components/UI/Select';
import Badge from '../../../Components/UI/Badge';
import Modal from '../../../Components/UI/Modal';
import { ArrowLeft, Edit2, Plus, Power, Route as RouteIcon } from 'lucide-react';

export default function RoutesIndex({ routes, cities }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingRoute, setEditingRoute] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        from_city_id: cities[0]?.id || '',
        to_city_id: cities[1]?.id || '',
        distance_km: '',
        duration_minutes: 180,
        one_way_price: 250,
        round_trip_discount: 40,
    });

    const openCreate = () => {
        setEditingRoute(null);
        reset();
        clearErrors();
        setModalOpen(true);
    };

    const openEdit = (route) => {
        setEditingRoute(route);
        clearErrors();
        setData({
            from_city_id: route.from_city_id,
            to_city_id: route.to_city_id,
            distance_km: route.distance_km || '',
            duration_minutes: route.duration_minutes,
            one_way_price: route.one_way_price,
            round_trip_discount: route.round_trip_discount,
        });
        setModalOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        if (editingRoute) {
            put(`/admin/routes/${editingRoute.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            post('/admin/routes', { onSuccess: () => setModalOpen(false) });
        }
    };

    return (
        <DashboardLayout title="خطوط السير والتسعير">
            <Head title="خطوط السير" />

            <Card
                title="خطوط السير بين المحافظات"
                subtitle="تحديد المدة التقديرية وسعر الذهاب وخصم الذهاب والعودة"
                noPadding
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        <span>إضافة خط سير</span>
                    </Button>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">خط السير</th>
                                <th className="py-3 px-4 text-right font-bold">المدة والمسافة</th>
                                <th className="py-3 px-4 text-right font-bold">سعر الذهاب</th>
                                <th className="py-3 px-4 text-right font-bold">خصم الذهاب والعودة</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {routes.map((r) => (
                                <tr key={r.id} className="hover:bg-muted/60">
                                    <td className="py-3.5 px-4 font-bold text-ink-900">
                                        <span className="inline-flex items-center gap-2">
                                            <RouteIcon className="h-4 w-4 text-brand-600" />
                                            <span>{r.from_city_name} ({r.from_city_code})</span>
                                            <ArrowLeft className="h-3.5 w-3.5 text-ink-400" />
                                            <span>{r.to_city_name} ({r.to_city_code})</span>
                                        </span>
                                    </td>
                                    <td className="py-3.5 px-4 text-ink-700">
                                        <p className="font-semibold">{r.formatted_duration}</p>
                                        {r.distance_km && <p className="text-xs text-ink-400">{r.distance_km} كم</p>}
                                    </td>
                                    <td className="py-3.5 px-4 font-extrabold text-brand-700">{r.one_way_price} ج.م</td>
                                    <td className="py-3.5 px-4 font-semibold text-accent-600">
                                        {r.round_trip_discount > 0 ? `${r.round_trip_discount} ج.م` : 'بدون خصم'}
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <Badge tone={r.is_active ? 'success' : 'danger'}>
                                            {r.is_active ? 'شغال' : 'موقوف'}
                                        </Badge>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <div className="flex items-center gap-2">
                                            <Button size="sm" variant="outline" onClick={() => openEdit(r)}>
                                                <Edit2 className="h-3.5 w-3.5" />
                                                <span>تعديل</span>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => router.patch(`/admin/routes/${r.id}/toggle`)}
                                            >
                                                <Power className="h-3.5 w-3.5" />
                                                <span>{r.is_active ? 'إيقاف' : 'تفعيل'}</span>
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editingRoute ? 'تعديل تسعيرة خط السير' : 'إضافة خط سير جديد'}
            >
                <form onSubmit={submit} className="space-y-4">
                    {!editingRoute && (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <Select
                                label="من محافظة"
                                value={data.from_city_id}
                                onChange={(e) => setData('from_city_id', e.target.value)}
                                error={errors.from_city_id}
                            >
                                {cities.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name} ({c.code})</option>
                                ))}
                            </Select>
                            <Select
                                label="إلى محافظة"
                                value={data.to_city_id}
                                onChange={(e) => setData('to_city_id', e.target.value)}
                                error={errors.to_city_id}
                            >
                                {cities.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name} ({c.code})</option>
                                ))}
                            </Select>
                        </div>
                    )}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <Input
                            label="مدة الرحلة (بالدقايق)"
                            type="number"
                            value={data.duration_minutes}
                            onChange={(e) => setData('duration_minutes', e.target.value)}
                            error={errors.duration_minutes}
                        />
                        <Input
                            label="المسافة بالكيلومتر (اختياري)"
                            type="number"
                            value={data.distance_km}
                            onChange={(e) => setData('distance_km', e.target.value)}
                            error={errors.distance_km}
                        />
                        <Input
                            label="سعر تذكرة الذهاب (ج.م)"
                            type="number"
                            step="0.5"
                            value={data.one_way_price}
                            onChange={(e) => setData('one_way_price', e.target.value)}
                            error={errors.one_way_price}
                        />
                        <Input
                            label="خصم الذهاب والعودة للكرسي (ج.م)"
                            type="number"
                            step="0.5"
                            value={data.round_trip_discount}
                            onChange={(e) => setData('round_trip_discount', e.target.value)}
                            error={errors.round_trip_discount}
                        />
                    </div>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>إلغاء</Button>
                        <Button type="submit" disabled={processing}>حفظ خط السير</Button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
