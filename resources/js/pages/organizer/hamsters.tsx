import { Form, Head, Link } from '@inertiajs/react';
import { Field, FormErrors } from '@/components/ticketing';
import { Button } from '@/components/ui/button';
import { index as events } from '@/routes/organizer/events';
import { destroy, store, update } from '@/routes/organizer/hamsters';
import type { Hamster, Organizer, Paginated } from '@/types/ticketing';
import { Pagination } from '@/components/ticketing';

function HamsterForm({
    team,
    hamster,
}: {
    team: Organizer;
    hamster?: Hamster;
}) {
    const key = hamster?.id ?? 'new';
    return (
        <Form
            {...(hamster
                ? update.form({ team: team.slug, hamster: hamster.id })
                : store.form(team.slug))}
            resetOnSuccess={hamster ? [] : ['name', 'description']}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <Field
                        id={`name-${key}`}
                        label="Кличка"
                        name="name"
                        defaultValue={hamster?.name}
                        required
                        maxLength={255}
                    />
                    <Field
                        id={`description-${key}`}
                        label="Краткое описание"
                        name="description"
                        defaultValue={hamster?.description}
                        required
                        maxLength={2000}
                    />
                    <FormErrors errors={errors} />
                    <Button
                        disabled={processing}
                        variant={hamster ? 'outline' : 'default'}
                    >
                        {processing
                            ? 'Сохраняем…'
                            : hamster
                              ? 'Сохранить изменения'
                              : 'Добавить хомяка'}
                    </Button>
                </>
            )}
        </Form>
    );
}

export default function Hamsters({
    team,
    hamsters,
}: {
    team: Organizer;
    hamsters: Paginated<Hamster>;
}) {
    return (
        <>
            <Head title="Хомяки команды" />
            <Link href={events(team.slug)} className="text-sm underline">
                Мероприятия команды
            </Link>
            <h1 className="mt-6 text-3xl font-semibold">
                Хомяки · {team.name}
            </h1>
            <p className="mt-3 text-muted-foreground">
                Участники программы вашей команды. Хомяка из программы удалить
                нельзя.
            </p>
            <div className="mt-8 grid items-start gap-10 lg:grid-cols-[20rem_1fr]">
                <section className="space-y-5 rounded-xl bg-muted/50 p-5">
                    <h2 className="text-xl font-semibold">Новый участник</h2>
                    <HamsterForm team={team} />
                </section>
                <section>
                    <h2 className="mb-5 text-xl font-semibold">
                        Карточки участников
                    </h2>
                    {!hamsters.data.length && (
                        <p className="text-muted-foreground">
                            Пока нет участников. Добавьте двух хомяков, чтобы
                            составить первый бой.
                        </p>
                    )}
                    {hamsters.data.map((hamster) => (
                        <article
                            key={hamster.id}
                            className="space-y-4 border-t py-6"
                        >
                            <HamsterForm team={team} hamster={hamster} />
                            <Form
                                {...destroy.form({
                                    team: team.slug,
                                    hamster: hamster.id,
                                })}
                                onBefore={() =>
                                    window.confirm(
                                        `Удалить карточку «${hamster.name}»?`,
                                    )
                                }
                            >
                                {({ processing, errors }) => (
                                    <div className="space-y-3">
                                        <Button
                                            variant="destructive"
                                            disabled={processing}
                                        >
                                            Удалить участника
                                        </Button>
                                        <FormErrors errors={errors} />
                                    </div>
                                )}
                            </Form>
                        </article>
                    ))}
                    <Pagination page={hamsters} />
                </section>
            </div>
        </>
    );
}
