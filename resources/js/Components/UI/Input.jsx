import React from 'react';

export default function Input({
    label,
    error,
    icon: Icon,
    className = '',
    id,
    ...props
}) {
    const inputId = id || props.name;

    return (
        <div className="space-y-1.5">
            {label && (
                <label htmlFor={inputId} className="block text-sm font-semibold text-ink-700">
                    {label}
                </label>
            )}
            <div className="relative">
                {Icon && (
                    <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400">
                        <Icon className="h-4 w-4" />
                    </span>
                )}
                <input
                    id={inputId}
                    className={`w-full rounded-xl border bg-surface px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 transition focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-600 ${
                        Icon ? 'pr-10' : ''
                    } ${error ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-line'} ${className}`}
                    {...props}
                />
            </div>
            {error && <p className="text-xs font-medium text-rose-600">{error}</p>}
        </div>
    );
}
