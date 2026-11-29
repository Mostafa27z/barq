import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Input from '../../../Components/UI/Input';
import Badge from '../../../Components/UI/Badge';
import Modal from '../../../Components/UI/Modal';
import { Edit2, MapPin, Plus, Power } from 'lucide-react';

export default function CitiesIndex({ cities }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingCity, setEditingCity] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        code: '',
        station_name: '',
        sort_order: 0,
    });

    const openCreate = () => {
        setEditingCity(null);
        reset();
        clearErrors();
        setModalOpen(true);
    };

    const openEdit = (city) => {
        setEditingCity(city);
        clearErrors();
        setData({
            name: city.name,
            code: city.code,
            station_name: city.station_name || '',
            sort_order: city.sort_order || 0,
        });
        setModalOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        if (editingCity) {
            put(`/admin/cities/${editingCity.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            post('/admin/cities', {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const toggleCity = (city) => {
        router.patch(`/admin/cities/${city.id}/toggle`);
    };

    return (
        <DashboardLayout title="إدارة المحافظات والمدن">
            <Head title="المحافظات والمدن" />

            <Card
                title="القائمة المعتمدة للمدن"
                subtitle="العميل وخدمة العملاء مش هيقدروا يحجزوا غير من المدن المفعلة هنا بس"
                noPadding
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        <span>إضافة محافظة</span>
                    </Button>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">المحافظة</th>
                                <th className="py-3 px-4 text-right font-bold">الكود</th>
                                <th className="py-3 px-4 text-right font-bold">اسم المحطة / الموقف</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {cities.map((city) => (
                                <tr key={city.id} className="hover:bg-muted/60">
                                    <td className="py-3.5 px-4 font-bold text-ink-900 inline-flex items-center gap-2">
                                        <MapPin className="h-4 w-4 text-brand-600" />
                                        {city.name}
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <span className="font-mono font-bold text-xs bg-brand-50 text-brand-700 border border-brand-200 px-2.5 py-1 rounded-lg">
                                            {city.code}
                                        </span>
                                    </td>
                                    <td className="py-3.5 px-4 text-ink-600">{city.station_name || '-'}</td>
                                    <td className="py-3.5 px-4">
                                        <Badge tone={city.is_active ? 'success' : 'danger'}>
                                            {city.is_active ? 'متاحة للحجز' : 'موقوفة'}
                                        </Badge>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <div className="flex items-center gap-2">
                                            <Button size="sm" variant="outline" onClick={() => openEdit(city)}>
                                                <Edit2 className="h-3.5 w-3.5" />
                                                <span>تعديل</span>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant={city.is_active ? 'ghost' : 'secondary'}
                                                onClick={() => toggleCity(city)}
                                            >
                                                <Power className="h-3.5 w-3.5" />
                                                <span>{city.is_active ? 'إيقاف' : 'تفعيل'}</span>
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
                title={editingCity ? 'تعديل بيانات المحافظة' : 'إضافة محافظة جديدة'}
            >
                <form onSubmit={submit} className="space-y-4">
                    <Input
                        label="اسم المحافظة (بالعربي)"
                        placeholder="مثال: القاهرة"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        error={errors.name}
                    />
                    <Input
                        label="كود المحافظة (3 حروف إنجليزي)"
                        placeholder="مثال: CAI"
                        maxLength={3}
                        value={data.code}
                        onChange={(e) => setData('code', e.target.value.toUpperCase())}
                        error={errors.code}
                    />
                    <Input
                        label="اسم المحطة الرئيسية"
                        placeholder="مثال: محطة رمسيس - موقف الترجمان"
                        value={data.station_name}
                        onChange={(e) => setData('station_name', e.target.value)}
                        error={errors.station_name}
                    />
                    <Input
                        label="ترتيب الظهور"
                        type="number"
                        value={data.sort_order}
                        onChange={(e) => setData('sort_order', e.target.value)}
                        error={errors.sort_order}
                    />
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>إلغاء</Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'جاري الحفظ...' : 'حفظ المحافظة'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
