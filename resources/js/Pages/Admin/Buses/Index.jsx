import React, { useMemo, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Input from '../../../Components/UI/Input';
import Select from '../../../Components/UI/Select';
import Badge from '../../../Components/UI/Badge';
import Modal from '../../../Components/UI/Modal';
import BusSeatPicker from '../../../Components/BusSeatPicker';
import { Bus as BusIcon, Edit2, Eye, Plus, Power } from 'lucide-react';

function buildPreviewGrid(totalSeats, layout) {
    const perRow = layout === '2x1' ? 3 : 4;
    const seats = [];
    const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    for (let i = 0; i < totalSeats; i++) {
        const r = Math.floor(i / perRow);
        const c = (i % perRow) + 1;
        seats.push(`${letters[r] || `R${r + 1}`}${c}`);
    }
    const rows = [];
    for (let i = 0; i < seats.length; i += perRow) {
        const chunk = seats.slice(i, i + perRow).map((s) => ({ seat_no: s, status: 'available' }));
        rows.push({
            row_label: chunk[0].seat_no.replace(/\d+/, ''),
            left: chunk.slice(0, 2),
            right: chunk.slice(2),
        });
    }
    return rows;
}

export default function BusesIndex({ buses }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [previewBus, setPreviewBus] = useState(null);
    const [editingBus, setEditingBus] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        plate_number: '',
        total_seats: 40,
        columns_layout: '2x2',
    });

    const previewGrid = useMemo(
        () => buildPreviewGrid(Number(data.total_seats) || 12, data.columns_layout),
        [data.total_seats, data.columns_layout],
    );

    const openCreate = () => {
        setEditingBus(null);
        reset();
        clearErrors();
        setModalOpen(true);
    };

    const openEdit = (bus) => {
        setEditingBus(bus);
        clearErrors();
        setData({
            name: bus.name,
            plate_number: bus.plate_number,
            total_seats: bus.total_seats,
            columns_layout: bus.columns_layout,
        });
        setModalOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        if (editingBus) {
            put(`/admin/buses/${editingBus.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            post('/admin/buses', { onSuccess: () => setModalOpen(false) });
        }
    };

    return (
        <DashboardLayout title="أسطول الأتوبيسات">
            <Head title="أسطول الأتوبيسات" />

            <Card
                title="الأتوبيسات المسجلة"
                subtitle="إدارة بيانات الأتوبيسات وتوزيع المقاعد (2x2 أو 2x1)"
                noPadding
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        <span>إضافة أتوبيس</span>
                    </Button>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">اسم الأتوبيس</th>
                                <th className="py-3 px-4 text-right font-bold">رقم اللوحة</th>
                                <th className="py-3 px-4 text-right font-bold">المقاعد والتخطيط</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {buses.map((bus) => (
                                <tr key={bus.id} className="hover:bg-muted/60">
                                    <td className="py-3.5 px-4 font-bold text-ink-900 inline-flex items-center gap-2">
                                        <BusIcon className="h-4 w-4 text-brand-600" />
                                        {bus.name}
                                    </td>
                                    <td className="py-3.5 px-4 font-semibold text-ink-700">{bus.plate_number}</td>
                                    <td className="py-3.5 px-4 text-ink-600">
                                        {bus.total_seats} مقعد ({bus.columns_layout})
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <Badge tone={bus.is_active ? 'success' : 'danger'}>
                                            {bus.is_active ? 'في الخدمة' : 'صيانة'}
                                        </Badge>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <div className="flex items-center gap-2">
                                            <Button size="sm" variant="secondary" onClick={() => setPreviewBus(bus)}>
                                                <Eye className="h-3.5 w-3.5" />
                                                <span>المقاعد</span>
                                            </Button>
                                            <Button size="sm" variant="outline" onClick={() => openEdit(bus)}>
                                                <Edit2 className="h-3.5 w-3.5" />
                                                <span>تعديل</span>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => router.patch(`/admin/buses/${bus.id}/toggle`)}
                                            >
                                                <Power className="h-3.5 w-3.5" />
                                                <span>{bus.is_active ? 'إيقاف' : 'تفعيل'}</span>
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
                title={editingBus ? 'تعديل بيانات الأتوبيس' : 'إضافة أتوبيس جديد'}
                maxWidth="max-w-2xl"
            >
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <Input
                            label="اسم الأتوبيس / الموديل"
                            placeholder="مثال: برق إكسبرس VIP 1"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            error={errors.name}
                        />
                        <Input
                            label="رقم اللوحة"
                            placeholder="مثال: أ ب ج 4521"
                            value={data.plate_number}
                            onChange={(e) => setData('plate_number', e.target.value)}
                            error={errors.plate_number}
                        />
                        <Select
                            label="توزيع الكراسي في الصف"
                            value={data.columns_layout}
                            onChange={(e) => setData('columns_layout', e.target.value)}
                            error={errors.columns_layout}
                        >
                            <option value="2x2">صف قياسي (2 + 2)</option>
                            <option value="2x1">صف (2 + 1)</option>
                        </Select>
                    </div>
                    <Input
                        label="إجمالي عدد المقاعد"
                        type="number"
                        min={12}
                        max={60}
                        value={data.total_seats}
                        onChange={(e) => setData('total_seats', e.target.value)}
                        error={errors.total_seats}
                    />
                    <div>
                        <p className="text-xs font-bold text-ink-700 mb-2">معاينة خريطة الكراعد:</p>
                        <BusSeatPicker grid={previewGrid} readOnly />
                    </div>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>إلغاء</Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'جاري الحفظ...' : 'حفظ الأتوبيس'}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={Boolean(previewBus)}
                onClose={() => setPreviewBus(null)}
                title={previewBus ? `خريطة مقاعد ${previewBus.name}` : ''}
                maxWidth="max-w-lg"
            >
                {previewBus && (
                    <BusSeatPicker
                        grid={buildPreviewGrid(previewBus.total_seats, previewBus.columns_layout)}
                        readOnly
                    />
                )}
            </Modal>
        </DashboardLayout>
    );
}
