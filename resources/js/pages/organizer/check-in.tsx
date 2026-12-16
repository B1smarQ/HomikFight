import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Field, FormErrors } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/organizer/events';
import { store } from '@/routes/organizer/tickets';
import type { ArenaEvent, Organizer, TicketResult } from '@/types/ticketing';

export default function CheckIn({
    team,
    event,
}: {
    team: Organizer;
    event: ArenaEvent;
}) {
    const form = useForm({ code: '', confirm: false });
    const { flash } = usePage();
    const result = flash?.ticketResult as TicketResult | undefined;
    const currentResult =
        result?.code === form.data.code.trim() ? result : undefined;
    const submit = (confirm: boolean) => {
        form.transform((data) => ({
            ...data,
            code: data.code.trim(),
            confirm,
        }));
        form.post(store.url({ team: team.slug, event: event.id }), {
            preserveScroll: true,
        });
    };
    return (
        <>
            <Head title="Проверка билетов" />
            <Link
                href={show({ team: team.slug, event: event.id })}
                className="text-sm underline"
            >
                Бронирования мероприятия
            </Link>
            <div className="mt-6 max-w-xl">
                <h1 className="text-3xl font-semibold">Проверка билетов</h1>
                <p className="mt-3 text-lg">{event.title}</p>
                <p className="mt-3 text-sm text-muted-foreground">
                    Вход открыт за час до начала и до окончания мероприятия.
                    Введите код, проверьте результат и подтвердите вход.
                </p>
                <form
                    className="mt-8 space-y-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        submit(false);
                    }}
                >
                    <Field
                        id="code"
                        label="Код билета"
                        autoComplete="off"
                        autoCapitalize="none"
                        spellCheck={false}
                        required
                        maxLength={64}
                        value={form.data.code}
                        onChange={(e) => form.setData('code', e.target.value)}
                    />
                    <FormErrors errors={form.errors} />
                    <Button disabled={form.processing}>
                        {form.processing ? 'Проверяем…' : 'Проверить билет'}
                    </Button>
                </form>
                {currentResult && (
                    <section
                        role="status"
                        aria-live="polite"
                        className={`mt-8 space-y-4 rounded-xl border p-6 ${['valid', 'checked_in'].includes(currentResult.status) ? 'border-green-600 dark:border-green-400' : 'border-destructive/50'}`}
                    >
                        <h2 className="text-xl font-semibold">
                            {currentResult.message}
                        </h2>
                        {currentResult.checked_in_at && (
                            <p>
                                Время входа:{' '}
                                {new Intl.DateTimeFormat('ru-RU', {
                                    dateStyle: 'short',
                                    timeStyle: 'short',
                                    timeZone: event.timezone,
                                }).format(
                                    new Date(currentResult.checked_in_at),
                                )}{' '}
                                ({event.timezone})
                            </p>
                        )}
                        {currentResult.can_check_in && (
                            <Button
                                type="button"
                                disabled={form.processing}
                                onClick={() => submit(true)}
                            >
                                {form.processing
                                    ? 'Регистрируем…'
                                    : 'Подтвердить вход'}
                            </Button>
                        )}
                    </section>
                )}
            </div>
        </>
    );
}
