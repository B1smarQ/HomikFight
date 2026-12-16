import { Form, Head, Link } from '@inertiajs/react';
import { ArrowUpRight, MapPin } from 'lucide-react';
import {
    EventTime,
    Field,
    FormErrors,
    Pagination,
} from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import { show } from '@/routes/events';
import type { ArenaEvent, Paginated } from '@/types/ticketing';

export default function Events({
    events,
    filters,
}: {
    events: Paginated<ArenaEvent>;
    filters: { search?: string; date?: string };
}) {
    return (
        <>
            <Head title="Афиша хомячьих боёв" />
            <div className="mb-10 max-w-2xl">
                <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                    Маленькие бойцы.
                    <br />
                    Большой вечер.
                </h1>
                <p className="mt-5 text-lg text-muted-foreground">
                    Выберите мероприятие, познакомьтесь с участниками и
                    забронируйте места на арене.
                </p>
            </div>
            <Form
                action={home.url()}
                method="get"
                className="mb-8 grid items-end gap-4 sm:grid-cols-[1fr_14rem_auto_auto]"
            >
                {({ processing, errors }) => (
                    <>
                        <Field
                            id="search"
                            label="Название мероприятия"
                            name="search"
                            type="search"
                            defaultValue={filters.search}
                            placeholder="Поиск в афише"
                            maxLength={255}
                        />
                        <Field
                            id="date"
                            label="Дата мероприятия"
                            name="date"
                            type="date"
                            defaultValue={filters.date}
                        />
                        <Button disabled={processing}>
                            {processing ? 'Ищем…' : 'Найти'}
                        </Button>
                        <Button asChild variant="ghost">
                            <Link href={home()}>Сбросить</Link>
                        </Button>
                        <div className="sm:col-span-4">
                            <FormErrors errors={errors} />
                        </div>
                    </>
                )}
            </Form>
            <div className="flex items-baseline justify-between gap-4 border-b pb-3">
                <h2 className="text-xl font-semibold">Ближайшие мероприятия</h2>
                <span className="text-sm text-muted-foreground">
                    Найдено: {events.total}
                </span>
            </div>
            {events.data.length === 0 && (
                <div className="py-16">
                    <h3 className="text-xl font-medium">
                        Пока нет мероприятий
                    </h3>
                    <p className="mt-2 text-muted-foreground">
                        Попробуйте другую дату или сбросьте поиск.
                    </p>
                </div>
            )}
            <div>
                {events.data.map((event) => (
                    <article
                        key={event.id}
                        className="grid gap-4 border-b py-7 sm:grid-cols-[1fr_auto]"
                    >
                        <div className="min-w-0">
                            <p className="mb-2 text-sm text-muted-foreground">
                                <EventTime event={event} />
                            </p>
                            <Link
                                href={show(event.id)}
                                className="group inline-flex items-center gap-3 text-2xl font-semibold break-words hover:underline"
                            >
                                <h3>{event.title}</h3>
                                <ArrowUpRight
                                    className="size-5 shrink-0"
                                    aria-hidden="true"
                                />
                            </Link>
                            <p className="mt-3 flex items-center gap-2 text-sm">
                                <MapPin
                                    className="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {event.venue}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Организатор: {event.team.name}
                            </p>
                        </div>
                        <div className="flex items-center gap-4 sm:flex-col sm:items-end sm:justify-between">
                            <span className="text-sm font-medium">
                                {Math.max(
                                    0,
                                    event.capacity - (event.occupied ?? 0),
                                )}{' '}
                                мест доступно
                            </span>
                            <Button asChild variant="outline">
                                <Link href={show(event.id)}>
                                    Программа и билеты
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
