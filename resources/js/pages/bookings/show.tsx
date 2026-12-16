import { Head, Link, useForm } from '@inertiajs/react';
import { EventTime, FormErrors, statusLabel } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { destroy, index } from '@/routes/bookings';
import { show as eventShow } from '@/routes/events';
import { show as organizerShow } from '@/routes/organizer/events';
import type { Booking, Organizer } from '@/types/ticketing';

export default function BookingDetails({
    booking,
    canCancel,
    organizerTeam,
}: {
    booking: Booking;
    canCancel: boolean;
    organizerTeam?: Organizer;
}) {
    const form = useForm({});
    return (
        <>
            <Head title={`Бронирование ${booking.number}`} />
            <Link
                href={
                    organizerTeam
                        ? organizerShow({
                              team: organizerTeam.slug,
                              event: booking.event.id,
                          })
                        : index()
                }
                className="text-sm underline underline-offset-4"
            >
                {organizerTeam ? 'К списку зрителей' : 'Мои бронирования'}
            </Link>
            <div className="mt-6 flex flex-wrap items-center gap-4">
                <h1 className="text-3xl font-semibold break-all">
                    {booking.number}
                </h1>
                <Badge variant="secondary">{statusLabel[booking.status]}</Badge>
            </div>
            <h2 className="mt-6 text-xl font-medium">
                <Link
                    href={eventShow(booking.event.id)}
                    className="hover:underline"
                >
                    {booking.event.title}
                </Link>
            </h2>
            <p className="mt-2 text-muted-foreground">
                <EventTime event={booking.event} />
            </p>
            <p className="mt-2">
                {booking.event.venue} · {booking.event.address}
            </p>
            {organizerTeam && (
                <p className="mt-4">
                    Зритель: {booking.user?.name ?? 'Аккаунт удалён'} ·{' '}
                    {booking.user?.email}
                </p>
            )}
            {booking.event.cancellation_reason && (
                <p
                    role="alert"
                    className="mt-6 rounded-lg border border-destructive/50 p-4"
                >
                    Мероприятие отменено: {booking.event.cancellation_reason}
                </p>
            )}
            <h2 className="mt-10 text-2xl font-semibold">
                Билеты ({booking.quantity})
            </h2>
            <p className="mt-2 text-sm text-muted-foreground">
                Покажите код сотруднику на входе. Каждый билет используется один
                раз.
            </p>
            <div className="mt-5 grid gap-4 md:grid-cols-2">
                {booking.tickets.map((ticket, i) => (
                    <article key={ticket.id} className="rounded-xl border p-5">
                        <div className="flex items-center justify-between gap-3">
                            <h3 className="font-medium">Билет {i + 1}</h3>
                            <Badge
                                variant={
                                    ticket.status === 'cancelled'
                                        ? 'destructive'
                                        : 'secondary'
                                }
                            >
                                {statusLabel[ticket.status]}
                            </Badge>
                        </div>
                        <code className="mt-5 block text-base leading-relaxed break-all select-all">
                            {ticket.code}
                        </code>
                        {ticket.checked_in_at && (
                            <p className="mt-3 text-sm text-muted-foreground">
                                Вход:{' '}
                                {new Intl.DateTimeFormat('ru-RU', {
                                    dateStyle: 'short',
                                    timeStyle: 'short',
                                    timeZone: booking.event.timezone,
                                }).format(new Date(ticket.checked_in_at))}{' '}
                                ({booking.event.timezone})
                            </p>
                        )}
                    </article>
                ))}
            </div>
            {canCancel && (
                <form
                    className="mt-10 max-w-xl space-y-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        if (
                            window.confirm(
                                'Отменить всё бронирование? Все билеты станут недействительными.',
                            )
                        )
                            form.delete(destroy.url(booking.id));
                    }}
                >
                    <p className="text-sm text-muted-foreground">
                        Отмена аннулирует все билеты и вернёт места в афишу.
                    </p>
                    <FormErrors errors={form.errors} />
                    <Button variant="destructive" disabled={form.processing}>
                        {form.processing
                            ? 'Отменяем…'
                            : 'Отменить бронирование'}
                    </Button>
                </form>
            )}
        </>
    );
}
