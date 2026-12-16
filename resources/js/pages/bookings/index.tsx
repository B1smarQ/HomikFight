import { Head, Link } from '@inertiajs/react';
import { EventTime, Pagination, statusLabel } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { home } from '@/routes';
import { show } from '@/routes/bookings';
import type { Booking, Paginated } from '@/types/ticketing';

export default function Bookings({
    bookings,
}: {
    bookings: Paginated<Booking>;
}) {
    return (
        <>
            <Head title="Мои бронирования" />
            <h1 className="text-3xl font-semibold">Мои бронирования</h1>
            <p className="mt-3 text-muted-foreground">
                Предстоящие и прошедшие мероприятия. Билеты всегда доступны
                здесь.
            </p>
            {!bookings.data.length && (
                <div className="space-y-4 py-16">
                    <p>У вас пока нет бронирований.</p>
                    <Button asChild>
                        <Link href={home()}>Выбрать мероприятие</Link>
                    </Button>
                </div>
            )}
            <div className="mt-8">
                {bookings.data.map((booking) => (
                    <article
                        key={booking.id}
                        className="flex flex-wrap items-center justify-between gap-5 border-t py-6"
                    >
                        <div className="min-w-0">
                            <Badge variant="secondary">
                                {statusLabel[booking.status]}
                            </Badge>
                            <h2 className="mt-3 text-xl font-medium break-words">
                                <Link
                                    href={show(booking.id)}
                                    className="hover:underline"
                                >
                                    {booking.event.title}
                                </Link>
                            </h2>
                            <p className="mt-2 text-sm text-muted-foreground">
                                <EventTime event={booking.event} />
                            </p>
                            <p className="mt-2 text-sm">
                                {booking.number} · Билетов: {booking.quantity}
                            </p>
                        </div>
                        <Button asChild variant="outline">
                            <Link href={show(booking.id)}>Открыть билеты</Link>
                        </Button>
                    </article>
                ))}
            </div>
            <Pagination page={bookings} />
        </>
    );
}
