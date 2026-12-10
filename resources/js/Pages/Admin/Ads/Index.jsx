import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Input from '../../../Components/UI/Input';
import Badge from '../../../Components/UI/Badge';
import Modal from '../../../Components/UI/Modal';
import { Clock, Edit2, Image as ImageIcon, Megaphone, Plus, Power, Trash2 } from 'lucide-react';

export default function AdsIndex({ ads }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingAd, setEditingAd] = useState(null);
    const [previewUrl, setPreviewUrl] = useState(null);

    const { data, setData, post, processing, errors, reset, clearErrors, transform } = useForm({
        title: '',
        description: '',
        image: null,
        image_url: '',
        duration_seconds: 5,
        sort_order: 0,
    });

    const openCreate = () => {
        setEditingAd(null);
        setPreviewUrl(null);
        reset();
        clearErrors();
        setModalOpen(true);
    };

    const openEdit = (ad) => {
        setEditingAd(ad);
        setPreviewUrl(ad.image_url || null);
        clearErrors();
        setData({
            title: ad.title,
            description: ad.description,
            image: null,
            image_url: ad.external_image_url || '',
            duration_seconds: ad.duration_seconds || 5,
            sort_order: ad.sort_order || 0,
        });
        setModalOpen(true);
    };

    const handleFileChange = (e) => {
        const file = e.target.files?.[0] || null;
        setData('image', file);
        if (file) {
            setPreviewUrl(URL.createObjectURL(file));
        }
    };

    const submit = (e) => {
        e.preventDefault();

        if (editingAd) {
            transform((formData) => ({
                ...formData,
                _method: 'put',
            }));
            post(`/admin/ads/${editingAd.id}`, {
                forceFormData: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            transform((formData) => formData);
            post('/admin/ads', {
                forceFormData: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const toggleAd = (ad) => {
        router.patch(`/admin/ads/${ad.id}/toggle`);
    };

    const deleteAd = (ad) => {
        if (window.confirm(`هل أنت متأكد من حذف الإعلان "${ad.title}"؟`)) {
            router.delete(`/admin/ads/${ad.id}`);
        }
    };

    return (
        <DashboardLayout title="إدارة إعلانات التطبيق">
            <Head title="إعلانات التطبيق" />

            <Card
                title="إعلانات الشاشات في تطبيق الموبايل"
                subtitle="كل إعلان بيحتوي على صورة وعنوان ووصف ومدة الظهور بالثواني"
                noPadding
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        <span>إضافة إعلان</span>
                    </Button>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">الصورة</th>
                                <th className="py-3 px-4 text-right font-bold">العنوان والوصف</th>
                                <th className="py-3 px-4 text-right font-bold">مدة الظهور</th>
                                <th className="py-3 px-4 text-right font-bold">الترتيب</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {ads.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="py-10 text-center text-ink-500">
                                        مفيش إعلانات مضافة حالياً.
                                    </td>
                                </tr>
                            )}
                            {ads.map((ad) => (
                                <tr key={ad.id} className="hover:bg-muted/60">
                                    <td className="py-3.5 px-4">
                                        {ad.image_url ? (
                                            <img
                                                src={ad.image_url}
                                                alt={ad.title}
                                                className="h-14 w-24 object-cover rounded-xl border border-line bg-muted"
                                            />
                                        ) : (
                                            <div className="h-14 w-24 rounded-xl border border-line bg-muted flex items-center justify-center text-ink-400">
                                                <ImageIcon className="h-5 w-5" />
                                            </div>
                                        )}
                                    </td>
                                    <td className="py-3.5 px-4 max-w-md">
                                        <div className="font-bold text-ink-900 flex items-center gap-2">
                                            <Megaphone className="h-4 w-4 text-brand-600 shrink-0" />
                                            <span>{ad.title}</span>
                                        </div>
                                        <p className="text-xs text-ink-600 mt-1 line-clamp-2">{ad.description}</p>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <span className="inline-flex items-center gap-1.5 font-bold text-xs bg-brand-50 text-brand-700 border border-brand-200 px-2.5 py-1 rounded-lg">
                                            <Clock className="h-3.5 w-3.5" />
                                            <span>{ad.duration_seconds} ثانية</span>
                                        </span>
                                    </td>
                                    <td className="py-3.5 px-4 text-ink-700 font-semibold">{ad.sort_order}</td>
                                    <td className="py-3.5 px-4">
                                        <Badge tone={ad.is_active ? 'success' : 'danger'}>
                                            {ad.is_active ? 'مفعل' : 'موقوف'}
                                        </Badge>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <div className="flex items-center gap-2">
                                            <Button size="sm" variant="outline" onClick={() => openEdit(ad)}>
                                                <Edit2 className="h-3.5 w-3.5" />
                                                <span>تعديل</span>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant={ad.is_active ? 'ghost' : 'secondary'}
                                                onClick={() => toggleAd(ad)}
                                            >
                                                <Power className="h-3.5 w-3.5" />
                                                <span>{ad.is_active ? 'إيقاف' : 'تفعيل'}</span>
                                            </Button>
                                            <Button size="sm" variant="danger" onClick={() => deleteAd(ad)}>
                                                <Trash2 className="h-3.5 w-3.5" />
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
                title={editingAd ? 'تعديل الإعلان' : 'إضافة إعلان جديد'}
            >
                <form onSubmit={submit} className="space-y-4">
                    <Input
                        label="عنوان الإعلان"
                        placeholder="مثال: خصم 20% على رحلات الغردقة"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        error={errors.title}
                    />

                    <div>
                        <label className="block text-xs font-bold text-ink-700 mb-1.5">
                            وصف الإعلان
                        </label>
                        <textarea
                            rows={3}
                            placeholder="اكتب تفاصيل الإعلان اللي هتظهر للعميل..."
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            className="w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500"
                        />
                        {errors.description && (
                            <p className="mt-1 text-xs font-semibold text-rose-600">{errors.description}</p>
                        )}
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-ink-700 mb-1.5">
                            صورة الإعلان (PNG / JPG / WEBP)
                        </label>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={handleFileChange}
                            className="block w-full text-xs text-ink-700 file:ml-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer"
                        />
                        {errors.image && (
                            <p className="mt-1 text-xs font-semibold text-rose-600">{errors.image}</p>
                        )}
                        {previewUrl && (
                            <img
                                src={previewUrl}
                                alt="معاينة الإعلان"
                                className="mt-2.5 h-32 w-full object-cover rounded-xl border border-line bg-muted"
                            />
                        )}
                    </div>

                    <Input
                        label="أو رابط صورة خارجي (اختياري)"
                        placeholder="https://example.com/banner.jpg"
                        value={data.image_url}
                        onChange={(e) => {
                            setData('image_url', e.target.value);
                            if (!data.image && e.target.value) {
                                setPreviewUrl(e.target.value);
                            }
                        }}
                        error={errors.image_url}
                    />

                    <div className="grid grid-cols-2 gap-3">
                        <Input
                            label="مدة الظهور (بالثواني)"
                            type="number"
                            min={1}
                            max={300}
                            value={data.duration_seconds}
                            onChange={(e) => setData('duration_seconds', e.target.value)}
                            error={errors.duration_seconds}
                        />
                        <Input
                            label="ترتيب الظهور"
                            type="number"
                            min={0}
                            value={data.sort_order}
                            onChange={(e) => setData('sort_order', e.target.value)}
                            error={errors.sort_order}
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>إلغاء</Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'جاري الحفظ...' : 'حفظ الإعلان'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
