import React from 'react';

export default function Select({
    label,
    error,
    children,
    className = '',
    id,
    ...props
}) {
    const selectId = id || props.name;

    return (
        <div className="space-y-1.5">
            {label && (
                <label htmlFor={selectId} className="block text-sm font-semibold text-ink-700">
                    {label}
                </label>
            )}
            <select
                id={selectId}
                className={`w-full rounded-xl border bg-surface px-3.5 py-2.5 text-sm text-ink-900 transition focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 ${
                    error ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-line'
                } ${className}`}
                {...props}
            >
                {children}
            </select>
            {error && <p className="text-xs font-medium text-rose-600">{error}</p>}
        </div>
    );
}
