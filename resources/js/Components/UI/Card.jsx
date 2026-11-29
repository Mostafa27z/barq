import React from 'react';

export default function Card({ title, subtitle, actions, children, className = '', noPadding = false }) {
    return (
        <div className={`bg-surface border border-line rounded-2xl shadow-xs ${className}`}>
            {(title || actions) && (
                <div className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-line">
                    <div>
                        {title && <h3 className="text-base font-bold text-ink-900">{title}</h3>}
                        {subtitle && <p className="text-xs text-ink-500 mt-0.5">{subtitle}</p>}
                    </div>
                    {actions && <div className="flex items-center gap-2">{actions}</div>}
                </div>
            )}
            <div className={noPadding ? '' : 'p-5'}>{children}</div>
        </div>
    );
}
