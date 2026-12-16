import { Form, Head, Link, useForm } from '@inertiajs/react';
import { Field, FormErrors, statusLabel } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import {
    cancel,
    destroy,
    index,
    publish,
    store,
    update,
} from '@/routes/organizer/events';
import { index as hamsterIndex } from '@/routes/organizer/hamsters';
import { show } from '@/routes/events';
import type { ArenaEvent, Hamster, Organizer } from '@/types/ticketing';

function localTime(value: string, timezone: string) {
    const parts = new Intl.DateTimeFormat('sv-SE', {
        timeZone: timezone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).format(new Date(value));
    return parts.replace(' ', 'T');
}

export default function EditEvent({
    team,
    event,
    hamsters,
}: {
    team: Organizer;
    event: ArenaEvent | null;
    hamsters: Hamster[];
}) {
    const draft = !event || event.status === 'draft';
    const cancelled = event?.status === 'cancelled';
    const form = useForm({
        title: event?.title ?? '',
        description: event?.description ?? '',
        venue: event?.venue ?? '',
        address: event?.address ?? '',
        starts_at: event ? localTime(event.starts_at, event.timezone) : '',
        ends_at: event ? localTime(event.ends_at, event.timezone) : '',
        timezone: event?.timezone ?? 'Europe/Saratov',
        capacity: event?.capacity ?? 50,
        bouts:
            event?.bouts.map((bout) => ({
                first_hamster_id: String(bout.first_hamster_id),
                second_hamster_id: String(bout.second_hamster_id),
            })) ?? [],
    });
    return (
        <>
            <Head
                title={event ? 'Настройки мероприятия' : 'Создать мероприятие'}
            />
            <Link href={index(team.slug)} className="text-sm underline">
                Мероприятия команды
            </Link>
            <div className="mt-6 flex flex-wrap items-center gap-4">
                <h1 className="text-3xl font-semibold">
                    {event ? event.title : 'Новое мероприятие'}
                </h1>
                {event && (
                    <Badge variant="secondary">
                        {statusLabel[event.status]}
                    </Badge>
                )}
            </div>
            <p className="mt-4 max-w-prose text-muted-foreground">
                {draft
                    ? 'Сначала сохраните черновик, затем опубликуйте его. Для публикации нужен хотя бы один бой.'
                    : 'После публикации можно менять описание и увеличивать вместимость. Остальные изменения требуют отмены и создания нового мероприятия.'}
            </p>
            <form
                className="mt-8 max-w-3xl space-y-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.transform((data) =>
                        draft
                            ? data
                            : ({
                                  description: data.description,
                                  capacity: data.capacity,
                              } as typeof data),
                    );
                    if (event)
                        form.put(
                            update.url({ team: team.slug, event: event.id }),
                        );
                    else form.post(store.url(team.slug));
                }}
            >
                <fieldset
                    disabled={cancelled || form.processing}
                    className="space-y-6 disabled:opacity-70"
                >
                    {draft && (
                        <Field
                            id="title"
                            label="Название"
                            value={form.data.title}
                            maxLength={255}
                            required
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                    )}
                    <div className="grid gap-2">
                        <Label htmlFor="description">Описание</Label>
                        <textarea
                            id="description"
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            required
                            maxLength={10000}
                            rows={5}
                            className="w-full rounded-md border bg-background px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-ring"
                        />
                    </div>
                    {draft && (
                        <>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <Field
                                    id="venue"
                                    label="Площадка"
                                    value={form.data.venue}
                                    maxLength={255}
                                    required
                                    onChange={(e) =>
                                        form.setData('venue', e.target.value)
                                    }
                                />
                                <Field
                                    id="address"
                                    label="Адрес"
                                    value={form.data.address}
                                    maxLength={255}
                                    required
                                    onChange={(e) =>
                                        form.setData('address', e.target.value)
                                    }
                                />
                            </div>
                            <Field
                                id="timezone"
                                label="Часовой пояс (IANA)"
                                value={form.data.timezone}
                                list="timezones"
                                required
                                onChange={(e) =>
                                    form.setData('timezone', e.target.value)
                                }
                            />
                            <datalist id="timezones">
                                {[
                                    'UTC',
                                    ...Intl.supportedValuesOf('timeZone'),
                                ].map((zone) => (
                                    <option key={zone} value={zone} />
                                ))}
                            </datalist>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <Field
                                    id="starts_at"
                                    label="Начало по времени мероприятия"
                                    type="datetime-local"
                                    value={form.data.starts_at}
                                    required
                                    onChange={(e) =>
                                        form.setData(
                                            'starts_at',
                                            e.target.value,
                                        )
                                    }
                                />
                                <Field
                                    id="ends_at"
                                    label="Окончание по времени мероприятия"
                                    type="datetime-local"
                                    value={form.data.ends_at}
                                    required
                                    onChange={(e) =>
                                        form.setData('ends_at', e.target.value)
                                    }
                                />
                            </div>
                        </>
                    )}
                    <Field
                        id="capacity"
                        label="Вместимость"
                        type="number"
                        min={draft ? 1 : event?.capacity}
                        max={1000000}
                        value={form.data.capacity}
                        required
                        onChange={(e) =>
                            form.setData('capacity', Number(e.target.value))
                        }
                    />
                    {draft && (
                        <section className="space-y-4 border-t pt-6">
                            <h2 className="text-xl font-semibold">Программа</h2>
                            {hamsters.length < 2 && (
                                <p className="text-sm">
                                    Нужны два участника.{' '}
                                    <Link
                                        href={hamsterIndex(team.slug)}
                                        className="underline"
                                    >
                                        Добавить хомяков
                                    </Link>{' '}
                                    (сначала сохраните черновик).
                                </p>
                            )}
                            {form.data.bouts.map((bout, i) => (
                                <fieldset
                                    key={i}
                                    className="space-y-3 rounded-lg border p-4"
                                >
                                    <legend className="px-2 font-medium">
                                        Бой {i + 1}
                                    </legend>
                                    <div className="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                        {(
                                            [
                                                'first_hamster_id',
                                                'second_hamster_id',
                                            ] as const
                                        ).map((field, j) => (
                                            <div
                                                key={field}
                                                className="grid gap-2"
                                            >
                                                <Label
                                                    htmlFor={`bout-${i}-${field}`}
                                                >
                                                    Участник {j + 1}
                                                </Label>
                                                <select
                                                    id={`bout-${i}-${field}`}
                                                    className="h-10 w-full rounded-md border bg-background px-3 text-base"
                                                    required
                                                    value={bout[field]}
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'bouts',
                                                            form.data.bouts.map(
                                                                (item, index) =>
                                                                    index === i
                                                                        ? {
                                                                              ...item,
                                                                              [field]:
                                                                                  e
                                                                                      .target
                                                                                      .value,
                                                                          }
                                                                        : item,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Выберите хомяка
                                                    </option>
                                                    {hamsters.map((hamster) => (
                                                        <option
                                                            key={hamster.id}
                                                            value={hamster.id}
                                                        >
                                                            {hamster.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        ))}
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                form.setData(
                                                    'bouts',
                                                    form.data.bouts.filter(
                                                        (_, index) =>
                                                            index !== i,
                                                    ),
                                                )
                                            }
                                            aria-label={`Удалить бой ${i + 1}`}
                                        >
                                            Удалить
                                        </Button>
                                    </div>
                                </fieldset>
                            ))}
                            <Button
                                type="button"
                                variant="outline"
                                disabled={
                                    hamsters.length < 2 ||
                                    form.data.bouts.length >= 100
                                }
                                onClick={() =>
                                    form.setData('bouts', [
                                        ...form.data.bouts,
                                        {
                                            first_hamster_id: '',
                                            second_hamster_id: '',
                                        },
                                    ])
                                }
                            >
                                Добавить бой
                            </Button>
                        </section>
                    )}
                    <FormErrors errors={form.errors} />
                    {!cancelled && (
                        <Button disabled={form.processing}>
                            {form.processing ? 'Сохраняем…' : 'Сохранить'}
                        </Button>
                    )}
                </fieldset>
            </form>
            {event && (
                <section className="mt-10 max-w-3xl space-y-5 border-t pt-6">
                    <div className="flex flex-wrap gap-3">
                        <Button asChild variant="outline">
                            <Link href={show(event.id)}>
                                Открыть страницу мероприятия
                            </Link>
                        </Button>
                        {draft && (
                            <Form
                                {...publish.form({
                                    team: team.slug,
                                    event: event.id,
                                })}
                            >
                                {({ processing, errors }) => (
                                    <div className="space-y-3">
                                        <Button disabled={processing}>
                                            {processing
                                                ? 'Публикуем…'
                                                : 'Опубликовать'}
                                        </Button>
                                        <FormErrors errors={errors} />
                                    </div>
                                )}
                            </Form>
                        )}
                    </div>
                    {draft && (
                        <Form
                            {...destroy.form({
                                team: team.slug,
                                event: event.id,
                            })}
                            onBefore={() =>
                                window.confirm(
                                    'Удалить черновик и его программу?',
                                )
                            }
                        >
                            {({ processing, errors }) => (
                                <div className="space-y-3">
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Удалить черновик
                                    </Button>
                                    <FormErrors errors={errors} />
                                </div>
                            )}
                        </Form>
                    )}
                    {event.status === 'published' && (
                        <Form
                            {...cancel.form({
                                team: team.slug,
                                event: event.id,
                            })}
                            onBefore={() =>
                                window.confirm(
                                    'Отменить мероприятие и аннулировать все билеты? Это действие нельзя отменить.',
                                )
                            }
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <h2 className="text-xl font-semibold">
                                        Отмена мероприятия
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        Доступна до начала. Все бронирования и
                                        билеты будут отменены.
                                    </p>
                                    <Label htmlFor="reason">
                                        Причина отмены (видна зрителям)
                                    </Label>
                                    <Input
                                        id="reason"
                                        name="reason"
                                        required
                                        maxLength={2000}
                                    />
                                    <FormErrors errors={errors} />
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        {processing
                                            ? 'Отменяем…'
                                            : 'Отменить мероприятие'}
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                    {cancelled && (
                        <p>Причина отмены: {event.cancellation_reason}</p>
                    )}
                </section>
            )}
        </>
    );
}
