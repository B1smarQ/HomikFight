import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { EventTime, Field, FormErrors } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { home, login, register } from '@/routes';
import { store } from '@/routes/bookings';
import { notice } from '@/routes/verification';
import type { ArenaEvent } from '@/types/ticketing';

export default function EventDetails({
    event,
    available,
    unavailableReason,
    requestKey,
}: {
    event: ArenaEvent;
    available: number;
    unavailableReason: string | null;
    requestKey: string;
}) {
    const { auth } = usePage().props;
    const form = useForm({ quantity: 1, request_key: requestKey });
    return (
        <>
            <Head title={event.title} />
            <Link
                href={home()}
                className="text-sm text-muted-foreground underline underline-offset-4"
            >
                Все мероприятия
            </Link>
            <div className="mt-6 grid items-start gap-10 lg:grid-cols-[1fr_20rem]">
                <div className="min-w-0 space-y-8">
                    <div>
                        {event.status === 'cancelled' && (
                            <Badge variant="destructive">
                                Мероприятие отменено
                            </Badge>
                        )}
                        {event.status === 'draft' && (
                            <Badge variant="secondary">Черновик</Badge>
                        )}
                        <h1 className="mt-3 text-4xl font-semibold tracking-tight break-words">
                            {event.title}
                        </h1>
                        <p className="mt-4 text-muted-foreground">
                            <EventTime event={event} />
                        </p>
                    </div>
                    {event.cancellation_reason && (
                        <div
                            role="alert"
                            className="rounded-lg border border-destructive/50 p-4"
                        >
                            <h2 className="font-semibold">Причина отмены</h2>
                            <p className="mt-2 whitespace-pre-wrap">
                                {event.cancellation_reason}
                            </p>
                        </div>
                    )}
                    <section>
                        <h2 className="text-xl font-semibold">О мероприятии</h2>
                        <p className="mt-3 max-w-prose break-words whitespace-pre-wrap">
                            {event.description}
                        </p>
                    </section>
                    <section>
                        <h2 className="text-xl font-semibold">Место встречи</h2>
                        <p className="mt-3 font-medium">{event.venue}</p>
                        <p className="mt-1 text-muted-foreground">
                            {event.address}
                        </p>
                        <p className="mt-3 text-sm">
                            Организатор: {event.team.name}
                        </p>
                    </section>
                    <section>
                        <h2 className="mb-3 text-xl font-semibold">
                            Программа боёв
                        </h2>
                        {event.bouts.length === 0 && (
                            <p className="text-muted-foreground">
                                Программа ещё не добавлена.
                            </p>
                        )}
                        <ol>
                            {event.bouts.map((bout) => (
                                <li key={bout.id} className="border-t py-5">
                                    <p className="mb-3 text-sm text-muted-foreground">
                                        Бой {bout.position}
                                    </p>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        {[
                                            bout.first_hamster,
                                            bout.second_hamster,
                                        ].map((hamster) => (
                                            <div key={hamster.id}>
                                                <h3 className="text-lg font-medium">
                                                    {hamster.name}
                                                </h3>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {hamster.description}
                                                </p>
                                            </div>
                                        ))}
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </section>
                </div>
                <aside className="rounded-xl bg-muted/50 p-6 lg:sticky lg:top-6">
                    <h2 className="text-xl font-semibold">
                        Билеты на весь вечер
                    </h2>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Бесплатно · Свободная рассадка
                        <br />
                        Один билет — все бои программы.
                    </p>
                    <p className="mt-5 text-lg font-medium">
                        Доступно мест: {available}
                    </p>
                    {unavailableReason ? (
                        <p role="status" className="mt-4">
                            {unavailableReason}
                        </p>
                    ) : !auth.user ? (
                        <div className="mt-5 space-y-3">
                            <Button asChild className="w-full">
                                <Link href={login()}>
                                    Войти и забронировать
                                </Link>
                            </Button>
                            <Link
                                href={register()}
                                className="block text-center text-sm underline"
                            >
                                Создать аккаунт
                            </Link>
                        </div>
                    ) : !auth.user.email_verified_at ? (
                        <Button asChild className="mt-5">
                            <Link href={notice()}>Подтвердить email</Link>
                        </Button>
                    ) : (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(store.url(event.id));
                            }}
                            className="mt-5 space-y-4"
                        >
                            <Field
                                id="quantity"
                                label="Количество билетов"
                                type="number"
                                min={1}
                                max={Math.min(10, available)}
                                required
                                value={form.data.quantity}
                                onChange={(e) =>
                                    form.setData(
                                        'quantity',
                                        Number(e.target.value),
                                    )
                                }
                            />
                            <FormErrors errors={form.errors} />
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Бронируем…'
                                    : 'Забронировать'}
                            </Button>
                            <p className="text-xs text-muted-foreground">
                                Не более 10 билетов на одно мероприятие. Отмена
                                доступна до начала, если билеты ещё не
                                использованы.
                            </p>
                        </form>
                    )}
                </aside>
            </div>
        </>
    );
}
