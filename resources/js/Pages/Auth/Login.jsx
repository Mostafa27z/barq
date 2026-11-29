import React from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Bus, Lock, LogIn, Phone, AlertCircle, CheckCircle2 } from 'lucide-react';
import Input from '../../Components/UI/Input';
import Button from '../../Components/UI/Button';

const DEMO_ACCOUNTS = [
    { label: 'مدير النظام', login: '01000000001', password: 'password123' },
    { label: 'خدمة العملاء', login: '01000000002', password: 'password123' },
    { label: 'سواق', login: '01000000003', password: 'password123' },
];

export default function Login() {
    const { flash } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login');
    };

    const fillDemo = (acc) => {
        setData({
            ...data,
            login: acc.login,
            password: acc.password,
        });
    };

    return (
        <div className="min-h-screen bg-page flex items-center justify-center p-4">
            <Head title="تسجيل الدخول" />

            <div className="w-full max-w-md space-y-5">
                <div className="bg-surface border border-line rounded-3xl shadow-sm overflow-hidden">
                    <div className="bg-brand-600 text-white px-6 py-7 text-center">
                        <div className="mx-auto h-14 w-14 rounded-2xl bg-white/15 flex items-center justify-center mb-3">
                            <Bus className="h-7 w-7 text-white" />
                        </div>
                        <h1 className="text-xl font-extrabold">شركة برق للنقل الجماعي</h1>
                        <p className="text-xs text-brand-100 mt-1">
                            بوابة الإدارة وخدمة العملاء والسواقين
                        </p>
                    </div>

                    <form onSubmit={submit} className="p-6 space-y-4">
                        {flash?.success && (
                            <div className="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 px-3.5 py-2.5 rounded-xl text-xs font-semibold">
                                <CheckCircle2 className="h-4 w-4 shrink-0" />
                                <span>{flash.success}</span>
                            </div>
                        )}

                        {errors.login && (
                            <div className="flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-700 px-3.5 py-2.5 rounded-xl text-xs font-semibold">
                                <AlertCircle className="h-4 w-4 shrink-0" />
                                <span>{errors.login}</span>
                            </div>
                        )}

                        <Input
                            label="رقم الموبايل أو الإيميل"
                            name="login"
                            type="text"
                            icon={Phone}
                            placeholder="مثال: 01000000001"
                            value={data.login}
                            onChange={(e) => setData('login', e.target.value)}
                            autoFocus
                        />

                        <Input
                            label="كلمة السر"
                            name="password"
                            type="password"
                            icon={Lock}
                            placeholder="اكتب كلمة السر"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            error={errors.password}
                        />

                        <label className="flex items-center gap-2 text-xs font-semibold text-ink-700 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="rounded border-line text-brand-600 focus:ring-brand-500"
                            />
                            <span>خليك فاكرني المرة الجاية</span>
                        </label>

                        <Button type="submit" disabled={processing} className="w-full" size="lg">
                            <LogIn className="h-4 w-4" />
                            <span>{processing ? 'جاري الدخول...' : 'دخول للوحة التحكم'}</span>
                        </Button>
                    </form>
                </div>

                <div className="bg-surface border border-line rounded-2xl p-4 space-y-2.5">
                    <p className="text-xs font-bold text-ink-700">حسابات تجريبية سريعة (اضغط للتعبئة):</p>
                    <div className="grid grid-cols-3 gap-2">
                        {DEMO_ACCOUNTS.map((acc) => (
                            <button
                                key={acc.login}
                                type="button"
                                onClick={() => fillDemo(acc)}
                                className="text-xs font-semibold py-2 px-2 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 transition cursor-pointer"
                            >
                                {acc.label}
                            </button>
                        ))}
                    </div>
                    <p className="text-[11px] text-ink-400 text-center">
                        العميل والمشرف تسجيلهم من خلال تطبيق الموبايل (API)
                    </p>
                </div>
            </div>
        </div>
    );
}
