import React from 'react';
import Modal from './UI/Modal';
import Button from './UI/Button';
import Badge from './UI/Badge';
import { Bus, Calendar, Clock, Printer, QrCode, Ticket as TicketIcon, ArrowLeft } from 'lucide-react';

export default function TicketReceiptModal({ open, onClose, booking }) {
    if (!booking) return null;

    const handlePrint = () => {
        window.print();
    };

    return (
        <Modal
            open={open}
            onClose={onClose}
            title={`إيصال حجز رقم ${booking.booking_reference}`}
            maxWidth="max-w-2xl"
        >
            <div className="space-y-4">
                <div className="bg-brand-600 text-white rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-xs text-brand-100">شركة برق للنقل الجماعي</p>
                        <h4 className="text-lg font-extrabold mt-0.5">{booking.booking_reference}</h4>
                        <p className="text-xs text-brand-100 mt-0.5">
                            الراكب: {booking.passenger_name} ({booking.passenger_phone})
                        </p>
                    </div>
                    <div className="text-left">
                        <Badge tone="accent">{booking.trip_type_label}</Badge>
                        <p className="text-xl font-extrabold mt-2">{booking.total_amount} ج.م</p>
                        {booking.discount_amount > 0 && (
                            <p className="text-xs text-brand-100">خصم ذهاب وعودة: {booking.discount_amount} ج.م</p>
                        )}
                    </div>
                </div>

                <div className="space-y-3">
                    {(booking.tickets || []).map((ticket) => (
                        <div
                            key={ticket.id}
                            className="border border-line rounded-2xl p-4 bg-muted flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                        >
                            <div className="space-y-2 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge tone={ticket.leg_type === 'return' ? 'accent' : 'brand'}>
                                        {ticket.leg_label}
                                    </Badge>
                                    <span className="text-xs font-bold text-ink-500 inline-flex items-center gap-1">
                                        <TicketIcon className="h-3.5 w-3.5" />
                                        {ticket.ticket_number}
                                    </span>
                                    <Badge tone="success">مقعد {ticket.seat_no}</Badge>
                                </div>

                                <div className="flex items-center gap-3 pt-1">
                                    <div>
                                        <p className="text-base font-extrabold text-ink-900">
                                            {ticket.from_city?.code}
                                        </p>
                                        <p className="text-xs text-ink-500">{ticket.from_city?.name}</p>
                                    </div>
                                    <div className="flex items-center gap-1 text-brand-600">
                                        <span className="h-px w-6 bg-line" />
                                        <Bus className="h-4 w-4" />
                                        <ArrowLeft className="h-3.5 w-3.5" />
                                        <span className="h-px w-6 bg-line" />
                                    </div>
                                    <div>
                                        <p className="text-base font-extrabold text-ink-900">
                                            {ticket.to_city?.code}
                                        </p>
                                        <p className="text-xs text-ink-500">{ticket.to_city?.name}</p>
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-4 text-xs text-ink-700 pt-1">
                                    <span className="inline-flex items-center gap-1">
                                        <Calendar className="h-3.5 w-3.5 text-brand-600" />
                                        {ticket.departure_date_formatted}
                                    </span>
                                    <span className="inline-flex items-center gap-1">
                                        <Clock className="h-3.5 w-3.5 text-brand-600" />
                                        {ticket.departure_time}
                                    </span>
                                    {ticket.bus_name && (
                                        <span className="text-ink-500">{ticket.bus_name}</span>
                                    )}
                                </div>
                            </div>

                            <div className="flex flex-col items-center justify-center bg-surface border border-line rounded-xl p-3 shrink-0">
                                <QrCode className="h-12 w-12 text-ink-900" />
                                <span className="text-[10px] font-mono text-ink-500 mt-1">
                                    {ticket.qr_token?.slice(0, 10)}...
                                </span>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="flex items-center justify-between pt-2 border-t border-line no-print">
                    <span className="text-xs text-ink-500">
                        مرجع الدفع: {booking.transaction_reference || 'نقدي'}
                    </span>
                    <div className="flex items-center gap-2">
                        <Button variant="outline" onClick={onClose}>
                            قفل
                        </Button>
                        <Button onClick={handlePrint}>
                            <Printer className="h-4 w-4" />
                            <span>طباعة التذكرة</span>
                        </Button>
                    </div>
                </div>
            </div>
        </Modal>
    );
}
