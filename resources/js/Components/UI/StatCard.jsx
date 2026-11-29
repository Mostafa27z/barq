import React from 'react';

export default function StatCard({ title, value, subtitle, icon: Icon, tone = 'brand' }) {
    const iconBg = tone === 'accent' ? 'bg-accent-50 text-accent-600' : 'bg-brand-50 text-brand-600';

    return (
        <div className="bg-surface border border-line rounded-2xl p-5 shadow-xs flex items-start justify-between gap-4">
            <div>
                <p className="text-xs font-semibold text-ink-500">{title}</p>
                <p className="text-2xl font-extrabold text-ink-900 mt-1.5">{value}</p>
                {subtitle && <p className="text-xs text-ink-400 mt-1">{subtitle}</p>}
            </div>
            {Icon && (
                <div className={`h-11 w-11 rounded-xl flex items-center justify-center shrink-0 ${iconBg}`}>
                    <Icon className="h-5 w-5" />
                </div>
            )}
        </div>
    );
}
