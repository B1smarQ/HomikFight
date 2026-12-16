import { Form, Head, Link } from '@inertiajs/react';
import {
    EventTime,
    Field,
    FormErrors,
    Pagination,
    statusLabel,
} from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { edit, index, show } from '@/routes/organizer/events';
import { index as checkIn } from '@/routes/organizer/tickets';
import { show as bookingShow } from '@/routes/organizer/bookings';
import type {
    ArenaEvent,
    Booking,
    Organizer,
    Paginated,
} from '@/types/ticketing';

export default function EventBookings({
    team,
    event,
    bookings,
    stats,
    filters,
}: {
    team: Organizer;
    event: ArenaEvent;
    bookings: Paginated<Booking>;
    stats: {
        valid: number;
        used: number;
        available: number;
        cancelled: number;
    };
    filters: { search?: string };
}) {
    const args = { team: team.slug, event: event.id };
    return (
        <>
            <Head title={`Бронирования · ${event.title}`} />
            <Link href={index(team.slug)} className="text-sm underline">
                Мероприятия команды
            </Link>
            <div className="mt-6 flex flex-wrap items-start justify-between gap-5">
                <div className="min-w-0">
                    <h1 className="text-3xl font-semibold break-words">
                        {event.title}
                    </h1>
                    <p className="mt-3 text-sm text-muted-foreground">
                        <EventTime event={event} />
                    </p>
                    <p className="mt-2">{statusLabel[event.status]}</p>
                </div>
                <div className="flex gap-3">
                    <Button asChild variant="outline">
                        <Link href={edit(args)}>Настройки</Link>
                    </Button>
                    <Button asChild>
                        <Link href={checkIn(args)}>Проверка билетов</Link>
                    </Button>
                </div>
            </div>
            <dl className="my-8 grid grid-cols-2 gap-6 rounded-xl bg-muted/50 p-6 sm:grid-cols-3 lg:grid-cols-6">
                {[
                    ['Вместимость', event.capacity],
                    ['Действительны', stats.valid],
                    ['Использованы', stats.used],
                    ['Доступно', stats.available],
                    ['Отменено броней', stats.cancelled],
                    ['Всего входов', stats.used],
                ].map(([label, value]) => (
                    <div key={label}>
                        <dt className="text-sm text-muted-foreground">
                            {label}
                        </dt>
                        <dd className="mt-2 text-2xl font-semibold tabular-nums">
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>
            <h2 className="text-xl font-semibold">
                Бронирования ({bookings.total})
            </h2>
            <Form
                action={show.url(args)}
                method="get"
                className="my-5 flex flex-wrap items-end gap-3"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="w-full sm:max-w-sm">
                            <Field
                                id="search"
                                label="Номер бронирования или email"
                                name="search"
                                type="search"
                                defaultValue={filters.search}
                                maxLength={255}
                            />
                        </div>
                        <Button disabled={processing}>
                            {processing ? 'Ищем…' : 'Найти'}
                        </Button>
                        <Link
                            href={show(args)}
                            className="py-2 text-sm underline"
                        >
                            Сбросить
                        </Link>
                        <FormErrors errors={errors} />
                    </>
                )}
            </Form>
            {!bookings.data.length && (
                <p className="py-12 text-muted-foreground">
                    Бронирования не найдены.
                </p>
            )}
            <div className="divide-y">
                {bookings.data.map((booking) => (
                    <article
                        key={booking.id}
                        className="flex flex-wrap items-center justify-between gap-4 py-5"
                    >
                        <div className="min-w-0">
                            <Link
                                href={bookingShow({
                                    ...args,
                                    booking: booking.id,
                                })}
                                className="font-medium break-all underline underline-offset-4"
                            >
                                {booking.number}
                            </Link>
                            <p className="mt-2 break-all">
                                {booking.user?.email ?? 'Аккаунт удалён'}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Билетов: {booking.quantity} ·{' '}
                                {statusLabel[booking.status]}
                            </p>
                        </div>
                        <Button asChild variant="outline">
                            <Link
                                href={bookingShow({
                                    ...args,
                                    booking: booking.id,
                                })}
                            >
                                Детали
                            </Link>
                        </Button>
                    </article>
                ))}
            </div>
            <Pagination page={bookings} />
        </>
    );
}
