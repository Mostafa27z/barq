import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '../../../Layouts/DashboardLayout';
import Card from '../../../Components/UI/Card';
import Button from '../../../Components/UI/Button';
import Input from '../../../Components/UI/Input';
import Select from '../../../Components/UI/Select';
import Badge from '../../../Components/UI/Badge';
import Modal from '../../../Components/UI/Modal';
import { Edit2, Plus, Power, UserCheck } from 'lucide-react';

export default function UsersIndex({ users, roleOptions, filterRole }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingUser, setEditingUser] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        phone: '',
        email: '',
        role: 'customer_service',
        national_id: '',
        password: '',
    });

    const openCreate = () => {
        setEditingUser(null);
        reset();
        clearErrors();
        setModalOpen(true);
    };

    const openEdit = (u) => {
        setEditingUser(u);
        clearErrors();
        setData({
            name: u.name,
            phone: u.phone,
            email: u.email || '',
            role: u.role,
            national_id: u.national_id || '',
            password: '',
        });
        setModalOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        if (editingUser) {
            put(`/admin/users/${editingUser.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            post('/admin/users', { onSuccess: () => setModalOpen(false) });
        }
    };

    return (
        <DashboardLayout title="إدارة المستخدمين والموظفين">
            <Head title="المستخدمين" />

            <Card
                title="حسابات الموظفين والعملاء"
                subtitle="رقم الموبايل أساسي لكل الحسابات والإيميل اختياري"
                noPadding
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <select
                            value={filterRole}
                            onChange={(e) => router.get('/admin/users', { role: e.target.value }, { preserveState: true })}
                            className="rounded-xl border border-line bg-surface px-3 py-2 text-xs font-semibold text-ink-700"
                        >
                            <option value="">كل الأدوار</option>
                            {Object.entries(roleOptions).map(([val, label]) => (
                                <option key={val} value={val}>{label}</option>
                            ))}
                        </select>
                        <Button onClick={openCreate}>
                            <Plus className="h-4 w-4" />
                            <span>إضافة مستخدم</span>
                        </Button>
                    </div>
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead className="bg-muted text-ink-500 text-xs border-b border-line">
                            <tr>
                                <th className="py-3 px-4 text-right font-bold">الاسم</th>
                                <th className="py-3 px-4 text-right font-bold">رقم الموبايل</th>
                                <th className="py-3 px-4 text-right font-bold">الإيميل</th>
                                <th className="py-3 px-4 text-right font-bold">الدور الوظيفي</th>
                                <th className="py-3 px-4 text-right font-bold">الحالة</th>
                                <th className="py-3 px-4 text-right font-bold">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {users.map((u) => (
                                <tr key={u.id} className="hover:bg-muted/60">
                                    <td className="py-3.5 px-4 font-bold text-ink-900 inline-flex items-center gap-2">
                                        <UserCheck className="h-4 w-4 text-brand-600" />
                                        {u.name}
                                    </td>
                                    <td className="py-3.5 px-4 font-mono text-xs font-bold text-ink-800" dir="ltr">
                                        {u.phone}
                                    </td>
                                    <td className="py-3.5 px-4 text-xs text-ink-500">{u.email || '-'}</td>
                                    <td className="py-3.5 px-4">
                                        <Badge tone={u.role === 'admin' ? 'accent' : 'brand'}>
                                            {u.role_label}
                                        </Badge>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <Badge tone={u.is_active ? 'success' : 'danger'}>
                                            {u.is_active ? 'نشط' : 'موقوف'}
                                        </Badge>
                                    </td>
                                    <td className="py-3.5 px-4">
                                        <div className="flex items-center gap-2">
                                            <Button size="sm" variant="outline" onClick={() => openEdit(u)}>
                                                <Edit2 className="h-3.5 w-3.5" />
                                                <span>تعديل</span>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => router.patch(`/admin/users/${u.id}/toggle`)}
                                            >
                                                <Power className="h-3.5 w-3.5" />
                                                <span>{u.is_active ? 'إيقاف' : 'تفعيل'}</span>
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
                title={editingUser ? 'تعديل حساب المستخدم' : 'إضافة مستخدم جديد'}
            >
                <form onSubmit={submit} className="space-y-4">
                    <Input
                        label="الاسم بالكامل"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        error={errors.name}
                    />
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <Input
                            label="رقم الموبايل (إجباري)"
                            placeholder="010xxxxxxxx"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            error={errors.phone}
                        />
                        <Input
                            label="الإيميل (اختياري)"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            error={errors.email}
                        />
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <Select
                            label="الدور الوظيفي"
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                            error={errors.role}
                        >
                            {Object.entries(roleOptions).map(([val, label]) => (
                                <option key={val} value={val}>{label}</option>
                            ))}
                        </Select>
                        <Input
                            label="الرقم القومي (اختياري)"
                            value={data.national_id}
                            onChange={(e) => setData('national_id', e.target.value)}
                            error={errors.national_id}
                        />
                    </div>
                    <Input
                        label={editingUser ? 'كلمة سر جديدة (سيبها فاضية لو مش هتغيرها)' : 'كلمة السر'}
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        error={errors.password}
                    />
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>إلغاء</Button>
                        <Button type="submit" disabled={processing}>حفظ المستخدم</Button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
