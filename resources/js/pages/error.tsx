import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const messages: Record<number, [string, string]> = {
    403: [
        'Доступ закрыт',
        'У вас нет прав на это действие. Выберите свою команду или вернитесь в афишу.',
    ],
    404: [
        'Страница не найдена',
        'Проверьте ссылку. Возможно, мероприятие ещё не опубликовано.',
    ],
    419: [
        'Срок действия формы истёк',
        'Обновите страницу и повторите действие.',
    ],
    429: ['Слишком много запросов', 'Подождите минуту и попробуйте ещё раз.'],
    500: [
        'Не удалось выполнить запрос',
        'Попробуйте ещё раз позже. Повтор бронирования с тем же ключом не создаёт дубликат.',
    ],
    503: [
        'Арена временно недоступна',
        'Попробуйте вернуться через несколько минут.',
    ],
};

export default function ErrorPage({ status }: { status: number }) {
    const [title, description] = messages[status] ?? messages[500];
    return (
        <main className="mx-auto flex min-h-svh max-w-xl flex-col justify-center gap-6 px-6">
            <Head title={title} />
            <h1 className="text-3xl font-semibold">{title}</h1>
            <p className="text-muted-foreground">{description}</p>
            <Button asChild className="self-start">
                <Link href={home()}>Вернуться в афишу</Link>
            </Button>
        </main>
    );
}
