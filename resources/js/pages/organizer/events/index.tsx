import { Head, Link } from '@inertiajs/react';
import { EventTime, Pagination, statusLabel } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { create, edit, show } from '@/routes/organizer/events';
import { index as hamsters } from '@/routes/organizer/hamsters';
import { index as teams } from '@/routes/teams';
import type { ArenaEvent, Organizer, Paginated } from '@/types/ticketing';

export default function OrganizerEvents({
    team,
    events,
}: {
    team: Organizer;
    events: Paginated<ArenaEvent>;
}) {
    return (
        <>
            <Head title="Мероприятия организатора" />
            <div className="flex flex-wrap items-start justify-between gap-5">
                <div>
                    <h1 className="text-3xl font-semibold">Мероприятия</h1>
                    <p className="mt-3 text-muted-foreground">
                        Организатор: {team.name}
                    </p>
                    <Link
                        href={teams()}
                        className="mt-2 inline-block text-sm underline"
                    >
                        Выбрать другую команду
                    </Link>
                </div>
                <div className="flex flex-wrap gap-3">
                    <Button asChild variant="outline">
                        <Link href={hamsters(team.slug)}>Хомяки</Link>
                    </Button>
                    <Button asChild>
                        <Link href={create(team.slug)}>
                            Создать мероприятие
                        </Link>
                    </Button>
                </div>
            </div>
            {!events.data.length && (
                <div className="py-16">
                    <h2 className="text-xl font-medium">
                        Первый вечер начинается с программы
                    </h2>
                    <p className="mt-3 max-w-prose text-muted-foreground">
                        Добавьте карточки двух хомяков, создайте черновик
                        мероприятия и соберите программу. После публикации
                        зрители смогут бронировать билеты.
                    </p>
                </div>
            )}
            <div className="mt-8">
                {events.data.map((event) => (
                    <article
                        key={event.id}
                        className="flex flex-wrap items-center justify-between gap-5 border-t py-6"
                    >
                        <div className="min-w-0">
                            <Badge variant="secondary">
                                {statusLabel[event.status]}
                            </Badge>
                            <h2 className="mt-3 text-xl font-medium break-words">
                                {event.title}
                            </h2>
                            <p className="mt-2 text-sm text-muted-foreground">
                                <EventTime event={event} />
                            </p>
                            <p className="mt-2 text-sm">
                                Вместимость: {event.capacity}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild variant="outline">
                                <Link
                                    href={edit({
                                        team: team.slug,
                                        event: event.id,
                                    })}
                                >
                                    Настройки
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link
                                    href={show({
                                        team: team.slug,
                                        event: event.id,
                                    })}
                                >
                                    Бронирования и вход
                                </Link>
                            </Button>
                        </div>
                    </article>
                ))}
            </div>
            <Pagination page={events} />
        </>
    );
}
