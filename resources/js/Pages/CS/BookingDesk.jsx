import React, { useEffect, useMemo, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import DashboardLayout from '../../Layouts/DashboardLayout';
import Card from '../../Components/UI/Card';
import Button from '../../Components/UI/Button';
import Input from '../../Components/UI/Input';
import Select from '../../Components/UI/Select';
import Badge from '../../Components/UI/Badge';
import BusSeatPicker from '../../Components/BusSeatPicker';
import TicketReceiptModal from '../../Components/TicketReceiptModal';
import {
    ArrowLeft,
    ArrowLeftRight,
    Bus,
    Calendar,
    CheckCircle2,
    Clock,
    Phone,
    Search,
    Ticket,
    User,
    Wallet,
    AlertCircle,
} from 'lucide-react';

export default function BookingDesk({ cities, allowedDates }) {
    const { flash, errors: pageErrors } = usePage().props;

    const [tripType, setTripType] = useState('one_way');
    const [fromCityId, setFromCityId] = useState(cities[0]?.id ? String(cities[0].id) : '');
    const [toCityId, setToCityId] = useState(cities[1]?.id ? String(cities[1].id) : '');
    const [outboundDate, setOutboundDate] = useState(allowedDates[0]?.date || '');
    const [returnDate, setReturnDate] = useState(allowedDates[1]?.date || allowedDates[0]?.date || '');

    const [searching, setSearching] = useState(false);
    const [searchError, setSearchError] = useState('');
    const [outboundTrips, setOutboundTrips] = useState([]);
    const [returnTrips, setReturnTrips] = useState([]);
    const [hasSearched, setHasSearched] = useState(false);

    const [selectedOutboundTrip, setSelectedOutboundTrip] = useState(null);
    const [selectedReturnTrip, setSelectedReturnTrip] = useState(null);
    const [outboundSeatGrid, setOutboundSeatGrid] = useState([]);
    const [returnSeatGrid, setReturnSeatGrid] = useState([]);
    const [selectedOutboundSeats, setSelectedOutboundSeats] = useState([]);
    const [selectedReturnSeats, setSelectedReturnSeats] = useState([]);

    const [passengerPhone, setPassengerPhone] = useState('');
    const [passengerName, setPassengerName] = useState('');
    const [clientId, setClientId] = useState(null);
    const [paymentMethod, setPaymentMethod] = useState('cash');
    const [submitting, setSubmitting] = useState(false);

    const [receiptBooking, setReceiptBooking] = useState(null);

    useEffect(() => {
        if (flash?.created_booking) {
            setReceiptBooking(flash.created_booking);
            setSelectedOutboundSeats([]);
            setSelectedReturnSeats([]);
            if (selectedOutboundTrip) {
                loadTripSeats(selectedOutboundTrip.id, 'outbound');
            }
            if (selectedReturnTrip) {
                loadTripSeats(selectedReturnTrip.id, 'return');
            }
        }
    }, [flash?.created_booking]);

    const swapCities = () => {
        setFromCityId(toCityId);
        setToCityId(fromCityId);
    };

    const handleSearch = async () => {
        setSearching(true);
        setSearchError('');
        setSelectedOutboundTrip(null);
        setSelectedReturnTrip(null);
        setSelectedOutboundSeats([]);
        setSelectedReturnSeats([]);
        setOutboundSeatGrid([]);
        setReturnSeatGrid([]);

        try {
            const res = await axios.get('/cs/trips/search', {
                params: {
                    from_city_id: fromCityId,
                    to_city_id: toCityId,
                    date: outboundDate,
                    trip_type: tripType,
                    return_date: tripType === 'round_trip' ? returnDate : undefined,
                },
            });
            setOutboundTrips(res.data.outbound_trips || []);
            setReturnTrips(res.data.return_trips || []);
            setHasSearched(true);
        } catch (err) {
            const msg =
                err.response?.data?.message ||
                Object.values(err.response?.data?.errors || {})[0]?.[0] ||
                'حصلت مشكلة أثناء البحث عن الرحلات.';
            setSearchError(msg);
        } finally {
            setSearching(false);
        }
    };

    const loadTripSeats = async (tripId, leg) => {
        const res = await axios.get(`/cs/trips/${tripId}/seats`);
        if (leg === 'outbound') {
            setOutboundSeatGrid(res.data.seats.grid || []);
        } else {
            setReturnSeatGrid(res.data.seats.grid || []);
        }
    };

    const selectOutboundTrip = async (trip) => {
        setSelectedOutboundTrip(trip);
        setSelectedOutboundSeats([]);
        await loadTripSeats(trip.id, 'outbound');
    };

    const selectReturnTrip = async (trip) => {
        setSelectedReturnTrip(trip);
        setSelectedReturnSeats([]);
        await loadTripSeats(trip.id, 'return');
    };

    const toggleSeat = (seatNo, leg) => {
        if (leg === 'outbound') {
            setSelectedOutboundSeats((prev) =>
                prev.includes(seatNo) ? prev.filter((s) => s !== seatNo) : [...prev, seatNo],
            );
        } else {
            setSelectedReturnSeats((prev) =>
                prev.includes(seatNo) ? prev.filter((s) => s !== seatNo) : [...prev, seatNo],
            );
        }
    };

    const handlePhoneBlur = async () => {
        if (passengerPhone.trim().length < 10) return;
        try {
            const res = await axios.get('/cs/clients/lookup', { params: { phone: passengerPhone.trim() } });
            if (res.data.client) {
                setClientId(res.data.client.id);
                if (!passengerName) {
                    setPassengerName(res.data.client.name);
                }
            } else {
                setClientId(null);
            }
        } catch {
            // ignore lookup error
        }
    };

    const priceSummary = useMemo(() => {
        const seatsCount = selectedOutboundSeats.length;
        const outPrice = selectedOutboundTrip ? Number(selectedOutboundTrip.price) : 0;
        const retPrice =
            tripType === 'round_trip' && selectedReturnTrip ? Number(selectedReturnTrip.price) : 0;
        const subtotal = (outPrice + retPrice) * seatsCount;
        const discount =
            tripType === 'round_trip' && selectedOutboundTrip
                ? Math.min(subtotal, Number(selectedOutboundTrip.round_trip_discount || 0) * seatsCount)
                : 0;
        return {
            seatsCount,
            subtotal,
            discount,
            total: Math.max(0, subtotal - discount),
        };
    }, [selectedOutboundTrip, selectedReturnTrip, selectedOutboundSeats, tripType]);

    const handleConfirmBooking = (e) => {
        e.preventDefault();
        setSubmitting(true);
        router.post(
            '/cs/bookings',
            {
                trip_type: tripType,
                outbound_trip_id: selectedOutboundTrip?.id,
                outbound_seats: selectedOutboundSeats,
                return_trip_id: tripType === 'round_trip' ? selectedReturnTrip?.id : null,
                return_seats: tripType === 'round_trip' ? selectedReturnSeats : [],
                passenger_name: passengerName,
                passenger_phone: passengerPhone,
                payment_method: paymentMethod,
                client_id: clientId,
            },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const renderTripCard = (trip, selected, onSelect) => (
        <button
            key={trip.id}
            type="button"
            onClick={() => onSelect(trip)}
            className={`w-full text-right rounded-2xl border p-4 transition cursor-pointer ${
                selected?.id === trip.id
                    ? 'border-brand-600 bg-brand-50/70 ring-2 ring-brand-500/25'
                    : 'border-line bg-surface hover:border-brand-400'
            }`}
        >
            <div className="flex items-center justify-between gap-2 pb-2 border-b border-line">
                <div className="flex items-center gap-2">
                    <span className="text-sm font-extrabold text-ink-900">{trip.bus?.name}</span>
                </div>
                <span className="text-base font-extrabold text-brand-700">{trip.price} ج.م</span>
            </div>

            <div className="flex items-center justify-between gap-3 py-3">
                <div>
                    <p className="text-base font-extrabold text-ink-900">{trip.from_city?.code}</p>
                    <p className="text-xs text-ink-500">{trip.from_city?.name}</p>
                    <p className="text-xs font-bold text-ink-800 mt-1">{trip.departure_time}</p>
                </div>

                <div className="flex-1 flex flex-col items-center px-2">
                    <div className="flex items-center gap-1.5 text-brand-600 w-full justify-center">
                        <span className="h-px flex-1 border-t border-dashed border-brand-300" />
                        <span className="p-1.5 rounded-full bg-brand-50 border border-brand-200">
                            <Bus className="h-3.5 w-3.5" />
                        </span>
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span className="h-px flex-1 border-t border-dashed border-brand-300" />
                    </div>
                    <span className="text-[11px] font-semibold text-ink-500 mt-1">
                        المدة: {trip.duration_formatted}
                    </span>
                </div>

                <div className="text-left">
                    <p className="text-base font-extrabold text-ink-900">{trip.to_city?.code}</p>
                    <p className="text-xs text-ink-500">{trip.to_city?.name}</p>
                    <p className="text-xs font-bold text-ink-800 mt-1">{trip.arrival_time}</p>
                </div>
            </div>

            <div className="flex items-center justify-between text-xs pt-2 border-t border-line">
                <span className="text-ink-500">{trip.departure_date_formatted}</span>
                <Badge tone={trip.available_seats > 5 ? 'success' : 'warning'}>
                    متاح {trip.available_seats} مقعد
                </Badge>
            </div>
        </button>
    );

    const canSubmit =
        selectedOutboundTrip &&
        selectedOutboundSeats.length > 0 &&
        (tripType === 'one_way' ||
            (selectedReturnTrip && selectedReturnSeats.length === selectedOutboundSeats.length)) &&
        passengerName.trim().length > 0 &&
        passengerPhone.trim().length >= 10;

    return (
        <DashboardLayout title="شباك حجز التذاكر">
            <Head title="شباك حجز التذاكر" />

            <div className="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <div className="xl:col-span-2 space-y-5">
                    <Card title="1. بحث الرحلات (النهارده وبكره وبعد بكره فقط)">
                        <div className="space-y-4">
                            <div className="inline-flex rounded-xl bg-muted p-1 border border-line">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTripType('one_way');
                                        setSelectedReturnTrip(null);
                                        setSelectedReturnSeats([]);
                                    }}
                                    className={`px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer ${
                                        tripType === 'one_way'
                                            ? 'bg-brand-600 text-white shadow-xs'
                                            : 'text-ink-600 hover:text-ink-900'
                                    }`}
                                >
                                    ذهاب بس
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setTripType('round_trip')}
                                    className={`px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer ${
                                        tripType === 'round_trip'
                                            ? 'bg-brand-600 text-white shadow-xs'
                                            : 'text-ink-600 hover:text-ink-900'
                                    }`}
                                >
                                    ذهاب وعودة
                                </button>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-11 gap-3 items-end">
                                <div className="md:col-span-5">
                                    <Select
                                        label="من محافظة"
                                        value={fromCityId}
                                        onChange={(e) => setFromCityId(e.target.value)}
                                    >
                                        {cities.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name} ({c.code})</option>
                                        ))}
                                    </Select>
                                </div>
                                <div className="md:col-span-1 flex justify-center">
                                    <Button variant="outline" size="md" onClick={swapCities} title="تبديل المحافظات">
                                        <ArrowLeftRight className="h-4 w-4" />
                                    </Button>
                                </div>
                                <div className="md:col-span-5">
                                    <Select
                                        label="إلى محافظة"
                                        value={toCityId}
                                        onChange={(e) => setToCityId(e.target.value)}
                                    >
                                        {cities.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name} ({c.code})</option>
                                        ))}
                                    </Select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <p className="text-xs font-bold text-ink-700 mb-2 inline-flex items-center gap-1.5">
                                        <Calendar className="h-3.5 w-3.5 text-brand-600" />
                                        <span>تاريخ الذهاب</span>
                                    </p>
                                    <div className="grid grid-cols-3 gap-2">
                                        {allowedDates.map((d) => (
                                            <button
                                                key={d.date}
                                                type="button"
                                                onClick={() => {
                                                    setOutboundDate(d.date);
                                                    if (returnDate < d.date) {
                                                        setReturnDate(d.date);
                                                    }
                                                }}
                                                className={`rounded-xl border p-2.5 text-center transition cursor-pointer ${
                                                    outboundDate === d.date
                                                        ? 'bg-brand-600 border-brand-700 text-white'
                                                        : 'bg-surface border-line text-ink-700 hover:border-brand-400'
                                                }`}
                                            >
                                                <p className="text-[11px] font-bold">{d.label}</p>
                                                <p className="text-base font-extrabold">{d.day_number}</p>
                                                <p className="text-[10px] opacity-85">{d.day_name}</p>
                                            </button>
                                        ))}
                                    </div>
                                </div>

                                {tripType === 'round_trip' && (
                                    <div>
                                        <p className="text-xs font-bold text-ink-700 mb-2 inline-flex items-center gap-1.5">
                                            <Calendar className="h-3.5 w-3.5 text-accent-600" />
                                            <span>تاريخ العودة (خلال نفس الـ 3 أيام)</span>
                                        </p>
                                        <div className="grid grid-cols-3 gap-2">
                                            {allowedDates.map((d) => {
                                                const disabled = d.date < outboundDate;
                                                return (
                                                    <button
                                                        key={d.date}
                                                        type="button"
                                                        disabled={disabled}
                                                        onClick={() => setReturnDate(d.date)}
                                                        className={`rounded-xl border p-2.5 text-center transition ${
                                                            disabled
                                                                ? 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed'
                                                                : returnDate === d.date
                                                                ? 'bg-accent-500 border-accent-600 text-white cursor-pointer'
                                                                : 'bg-surface border-line text-ink-700 hover:border-accent-500 cursor-pointer'
                                                        }`}
                                                    >
                                                        <p className="text-[11px] font-bold">{d.label}</p>
                                                        <p className="text-base font-extrabold">{d.day_number}</p>
                                                        <p className="text-[10px] opacity-85">{d.day_name}</p>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}
                            </div>

                            {searchError && (
                                <div className="flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-700 px-3.5 py-2.5 rounded-xl text-xs font-semibold">
                                    <AlertCircle className="h-4 w-4 shrink-0" />
                                    <span>{searchError}</span>
                                </div>
                            )}

                            <div className="flex justify-end">
                                <Button onClick={handleSearch} disabled={searching} size="lg">
                                    <Search className="h-4 w-4" />
                                    <span>{searching ? 'بندور على الرحلات...' : 'عرض الرحلات المتاحة'}</span>
                                </Button>
                            </div>
                        </div>
                    </Card>

                    {hasSearched && (
                        <div className="space-y-5">
                            <Card title="2. اختار رحلة الذهاب">
                                {outboundTrips.length === 0 ? (
                                    <p className="text-sm text-ink-500 py-4 text-center">
                                        مفيش رحلات ذهاب متاحة في التاريخ ده.
                                    </p>
                                ) : (
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        {outboundTrips.map((t) =>
                                            renderTripCard(t, selectedOutboundTrip, selectOutboundTrip),
                                        )}
                                    </div>
                                )}

                                {selectedOutboundTrip && outboundSeatGrid.length > 0 && (
                                    <div className="mt-5 pt-5 border-t border-line">
                                        <p className="text-sm font-bold text-ink-900 mb-3">
                                            اختار مقاعد الذهاب ({selectedOutboundSeats.join('، ') || 'لم تختار بعد'}):
                                        </p>
                                        <BusSeatPicker
                                            grid={outboundSeatGrid}
                                            selectedSeats={selectedOutboundSeats}
                                            onToggleSeat={(seat) => toggleSeat(seat, 'outbound')}
                                        />
                                    </div>
                                )}
                            </Card>

                            {tripType === 'round_trip' && (
                                <Card title="3. اختار رحلة العودة">
                                    {returnTrips.length === 0 ? (
                                        <p className="text-sm text-ink-500 py-4 text-center">
                                            مفيش رحلات عودة متاحة في التاريخ ده.
                                        </p>
                                    ) : (
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            {returnTrips.map((t) =>
                                                renderTripCard(t, selectedReturnTrip, selectReturnTrip),
                                            )}
                                        </div>
                                    )}

                                    {selectedReturnTrip && returnSeatGrid.length > 0 && (
                                        <div className="mt-5 pt-5 border-t border-line">
                                            <p className="text-sm font-bold text-ink-900 mb-3">
                                                اختار مقاعد العودة (لازم {selectedOutboundSeats.length} مقاعد زي الذهاب):{' '}
                                                {selectedReturnSeats.join('، ') || 'لم تختار بعد'}
                                            </p>
                                            <BusSeatPicker
                                                grid={returnSeatGrid}
                                                selectedSeats={selectedReturnSeats}
                                                onToggleSeat={(seat) => toggleSeat(seat, 'return')}
                                            />
                                        </div>
                                    )}
                                </Card>
                            )}
                        </div>
                    )}
                </div>

                {/* Summary & Passenger Panel */}
                <div className="space-y-5">
                    <Card title="بيانات الراكب وتأكيد الحجز">
                        <form onSubmit={handleConfirmBooking} className="space-y-4">
                            <Input
                                label="رقم موبايل الراكب (إجباري)"
                                icon={Phone}
                                placeholder="010xxxxxxxx"
                                value={passengerPhone}
                                onChange={(e) => setPassengerPhone(e.target.value)}
                                onBlur={handlePhoneBlur}
                                error={pageErrors?.passenger_phone}
                            />

                            {clientId && (
                                <p className="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                                    <span>العميل مسجل قبل كده وهيتضاف الحجز لحسابه تلقائياً.</span>
                                </p>
                            )}

                            <Input
                                label="اسم الراكب بالكامل"
                                icon={User}
                                placeholder="اكتب الاسم ثلاثي"
                                value={passengerName}
                                onChange={(e) => setPassengerName(e.target.value)}
                                error={pageErrors?.passenger_name}
                            />

                            <Select
                                label="طريقة الدفع"
                                value={paymentMethod}
                                onChange={(e) => setPaymentMethod(e.target.value)}
                            >
                                <option value="cash">دفع كاش في الشباك</option>
                                <option value="mock_card">فيزا / كارت بنكي (تجريبي)</option>
                                <option value="mock_wallet">محفظة إلكترونية (تجريبي)</option>
                            </Select>

                            <div className="bg-muted border border-line rounded-2xl p-4 space-y-2 text-sm">
                                <div className="flex items-center justify-between text-ink-600">
                                    <span>عدد المقاعد</span>
                                    <span className="font-bold">{priceSummary.seatsCount}</span>
                                </div>
                                <div className="flex items-center justify-between text-ink-600">
                                    <span>المجموع الفرعي</span>
                                    <span className="font-bold">{priceSummary.subtotal} ج.م</span>
                                </div>
                                {priceSummary.discount > 0 && (
                                    <div className="flex items-center justify-between text-emerald-700">
                                        <span>خصم الذهاب والعودة</span>
                                        <span className="font-bold">- {priceSummary.discount} ج.م</span>
                                    </div>
                                )}
                                <div className="flex items-center justify-between pt-2 border-t border-line text-base font-extrabold text-brand-700">
                                    <span className="inline-flex items-center gap-1.5">
                                        <Wallet className="h-4 w-4" />
                                        <span>الإجمالي المطلوب</span>
                                    </span>
                                    <span>{priceSummary.total} ج.م</span>
                                </div>
                            </div>

                            {Object.keys(pageErrors || {}).length > 0 && (
                                <div className="bg-rose-50 border border-rose-200 text-rose-700 rounded-xl p-3 text-xs font-semibold space-y-1">
                                    {Object.values(pageErrors).map((msg, i) => (
                                        <p key={i}>{msg}</p>
                                    ))}
                                </div>
                            )}

                            <Button
                                type="submit"
                                disabled={!canSubmit || submitting}
                                className="w-full"
                                size="lg"
                            >
                                <Ticket className="h-4 w-4" />
                                <span>{submitting ? 'جاري إصدار التذكرة...' : 'تأكيد وإصدار التذكرة'}</span>
                            </Button>
                        </form>
                    </Card>
                </div>
            </div>

            <TicketReceiptModal
                open={Boolean(receiptBooking)}
                onClose={() => setReceiptBooking(null)}
                booking={receiptBooking}
            />
        </DashboardLayout>
    );
}
