import React from 'react';
import { Armchair, Disc, Check } from 'lucide-react';

export default function BusSeatPicker({
    grid = [],
    selectedSeats = [],
    onToggleSeat,
    readOnly = false,
}) {
    const renderSeat = (seat) => {
        const isBooked = seat.status === 'booked';
        const isSelected = selectedSeats.includes(seat.seat_no);

        return (
            <button
                key={seat.seat_no}
                type="button"
                disabled={isBooked || readOnly}
                onClick={() => !readOnly && !isBooked && onToggleSeat?.(seat.seat_no)}
                className={`relative flex flex-col items-center justify-center w-12 h-12 rounded-xl border text-xs font-bold transition ${
                    isBooked
                        ? 'bg-slate-200 border-slate-300 text-slate-400 cursor-not-allowed'
                        : isSelected
                        ? 'bg-brand-600 border-brand-700 text-white shadow-sm cursor-pointer scale-105'
                        : 'bg-surface border-line text-ink-700 hover:border-brand-500 hover:bg-brand-50 cursor-pointer'
                }`}
                title={
                    isBooked
                        ? `مقعد ${seat.seat_no} - محجوز`
                        : isSelected
                        ? `مقعد ${seat.seat_no} - مختار`
                        : `مقعد ${seat.seat_no} - متاح`
                }
            >
                <Armchair className="h-4 w-4 mb-0.5" />
                <span>{seat.seat_no}</span>
                {isSelected && (
                    <span className="absolute -top-1 -left-1 bg-accent-500 text-white rounded-full p-0.5">
                        <Check className="h-2.5 w-2.5" />
                    </span>
                )}
            </button>
        );
    };

    return (
        <div className="bg-muted border border-line rounded-2xl p-4">
            <div className="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-line">
                <div className="flex items-center gap-2 text-xs font-semibold text-ink-700">
                    <Disc className="h-5 w-5 text-brand-600" />
                    <span>مقدمة الأتوبيس (السواق)</span>
                </div>
                <div className="flex flex-wrap items-center gap-3 text-xs">
                    <span className="inline-flex items-center gap-1.5">
                        <span className="w-3.5 h-3.5 rounded bg-surface border border-line inline-block" />
                        <span className="text-ink-500">متاح</span>
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <span className="w-3.5 h-3.5 rounded bg-brand-600 inline-block" />
                        <span className="text-ink-500">اختيارك</span>
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <span className="w-3.5 h-3.5 rounded bg-slate-200 border border-slate-300 inline-block" />
                        <span className="text-ink-500">محجوز</span>
                    </span>
                </div>
            </div>

            <div className="space-y-2.5 max-w-sm mx-auto">
                {grid.map((row) => (
                    <div key={row.row_label} className="flex items-center justify-between gap-4">
                        <div className="flex items-center gap-2">
                            {row.left.map(renderSeat)}
                        </div>
                        <div className="text-[11px] font-bold text-ink-400 px-2 select-none">
                            {row.row_label}
                        </div>
                        <div className="flex items-center gap-2">
                            {row.right.map(renderSeat)}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
