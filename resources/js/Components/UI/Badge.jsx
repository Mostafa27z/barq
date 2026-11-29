import React from 'react';

const TONES = {
    brand: 'bg-brand-50 text-brand-700 border-brand-200',
    success: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    warning: 'bg-amber-50 text-amber-700 border-amber-200',
    danger: 'bg-rose-50 text-rose-700 border-rose-200',
    neutral: 'bg-slate-100 text-slate-700 border-slate-200',
    accent: 'bg-accent-50 text-accent-600 border-accent-100',
};

export default function Badge({ children, tone = 'neutral', className = '' }) {
    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold ${
                TONES[tone] || TONES.neutral
            } ${className}`}
        >
            {children}
        </span>
    );
}
