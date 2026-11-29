import React from 'react';
import { X } from 'lucide-react';

export default function Modal({ open, onClose, title, children, maxWidth = 'max-w-lg' }) {
    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/50 backdrop-blur-xs">
            <div className={`w-full ${maxWidth} bg-surface rounded-2xl border border-line shadow-xl overflow-hidden max-h-[92vh] flex flex-col`}>
                <div className="flex items-center justify-between px-5 py-4 border-b border-line shrink-0">
                    <h3 className="text-base font-bold text-ink-900">{title}</h3>
                    <button
                        type="button"
                        onClick={onClose}
                        className="p-1.5 rounded-lg text-ink-400 hover:text-ink-700 hover:bg-muted transition cursor-pointer"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>
                <div className="p-5 overflow-y-auto">{children}</div>
            </div>
        </div>
    );
}
