import React from 'react';
import { Head } from '@inertiajs/react';
import DashboardLayout from '../../Layouts/DashboardLayout';
import Card from '../../Components/UI/Card';
import Badge from '../../Components/UI/Badge';
import { ArrowLeft, Bus, Calendar, Clock, MapPin, Phone, Users } from 'lucide-react';

const STATUS_TONES = {
    scheduled: 'brand',
    boarding: 'accent',
    departed: 'warning',
    arrived: 'success',
    cancelled: 'danger',
};

export default function DriverTrips({ trips }) {
    return (
        <DashboardLayout title="جدول رحلاتي">
            <Head title="جدول رحلاتي" />

            <Card
                title="الرحلات المكلف بيها"
                subtitle="تفاصيل خط السير والأتوبيس والمشرف لكل رحلة"
            >
                {trips.length === 0 ? (
                    <div className="py-10 text-center text-ink-400 text-sm">
                        مفيش رحلات متسجلة ليك حالياً.
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {trips.map((trip) => (
                            <div
                                key={trip.id}
                                className="rounded-2xl border border-line bg-muted p-4 space-y-3"
                            >
                                <div className="flex items-center justify-between gap-2 pb-2.5 border-b border-line">
                                    <div>
                                        <p className="font-mono text-xs font-bold text-ink-500">{trip.trip_code}</p>
                                        <p className="text-sm font-extrabold text-ink-900 mt-0.5 inline-flex items-center gap-1.5">
                                            <Calendar className="h-4 w-4 text-brand-600" />
                                            <span>{trip.departure_date_formatted}</span>
                                        </p>
                                    </div>
                                    <Badge tone={STATUS_TONES[trip.status] || 'neutral'}>
                                        {trip.status_label}
                                    </Badge>
                                </div>

                                <div className="flex items-center justify-between gap-3 bg-surface rounded-xl p-3 border border-line">
                                    <div>
                                        <p className="text-base font-extrabold text-ink-900">{trip.from_code}</p>
                                        <p className="text-xs font-bold text-ink-700">{trip.from_city}</p>
                                        <p className="text-[11px] text-ink-500 inline-flex items-center gap-1 mt-0.5">
                                            <MapPin className="h-3 w-3 text-brand-600" />
                                            <span>{trip.from_station || '-'}</span>
                                        </p>
                                        <p className="text-xs font-bold text-brand-700 mt-1 inline-flex items-center gap-1">
                                            <Clock className="h-3.5 w-3.5" />
                                            <span>القيام: {trip.departure_time}</span>
                                        </p>
                                    </div>

                                    <ArrowLeft className="h-5 w-5 text-brand-600 shrink-0" />

                                    <div className="text-left">
                                        <p className="text-base font-extrabold text-ink-900">{trip.to_code}</p>
                                        <p className="text-xs font-bold text-ink-700">{trip.to_city}</p>
                                        <p className="text-[11px] text-ink-500 mt-0.5">{trip.to_station || '-'}</p>
                                        <p className="text-xs font-bold text-ink-700 mt-1">
                                            الوصول: {trip.arrival_time}
                                        </p>
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-2 text-xs">
                                    <div className="bg-surface border border-line rounded-xl p-2.5">
                                        <p className="text-ink-400 inline-flex items-center gap-1">
                                            <Bus className="h-3.5 w-3.5 text-brand-600" />
                                            <span>الأتوبيس</span>
                                        </p>
                                        <p className="font-bold text-ink-900 mt-0.5">{trip.bus_name}</p>
                                        <p className="text-ink-500">{trip.plate_number}</p>
                                    </div>
                                    <div className="bg-surface border border-line rounded-xl p-2.5">
                                        <p className="text-ink-400 inline-flex items-center gap-1">
                                            <Users className="h-3.5 w-3.5 text-brand-600" />
                                            <span>الركاب والمشرف</span>
                                        </p>
                                        <p className="font-bold text-ink-900 mt-0.5">
                                            محجوز {trip.booked_seats} من {trip.total_seats}
                                        </p>
                                        <p className="text-ink-600 inline-flex items-center gap-1 mt-0.5">
                                            <span>{trip.supervisor_name}</span>
                                            {trip.supervisor_phone && (
                                                <span className="inline-flex items-center gap-0.5 font-mono text-[11px]" dir="ltr">
                                                    <Phone className="h-2.5 w-2.5" />
                                                    {trip.supervisor_phone}
                                                </span>
                                            )}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </Card>
        </DashboardLayout>
    );
}
