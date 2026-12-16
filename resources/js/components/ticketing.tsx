import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ArenaEvent, Paginated } from '@/types/ticketing';

export const statusLabel = {
    draft: 'Черновик',
    published: 'Опубликовано',
    cancelled: 'Отменено',
    confirmed: 'Подтверждено',
    valid: 'Действителен',
    used: 'Использован',
};

export function EventTime({ event }: { event: ArenaEvent }) {
    const format = (value: string) =>
        new Intl.DateTimeFormat('ru-RU', {
            dateStyle: 'long',
            timeStyle: 'short',
            timeZone: event.timezone,
        }).format(new Date(value));
    return (
        <span>
            <time dateTime={event.starts_at}>{format(event.starts_at)}</time> —{' '}
            <time dateTime={event.ends_at}>{format(event.ends_at)}</time> (
            {event.timezone})
        </span>
    );
}

export function Pagination({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) return null;
    return (
        <nav
            aria-label="Страницы списка"
            className="flex flex-wrap items-center gap-4 py-6"
        >
            {page.prev_page_url && (
                <Button asChild variant="outline">
                    <Link href={page.prev_page_url}>Назад</Link>
                </Button>
            )}
            <span className="text-sm text-muted-foreground">
                Страница {page.current_page} из {page.last_page}
            </span>
            {page.next_page_url && (
                <Button asChild variant="outline">
                    <Link href={page.next_page_url}>Далее</Link>
                </Button>
            )}
        </nav>
    );
}

export function FormErrors({ errors }: { errors: object }) {
    const messages = Object.values(errors).filter(Boolean) as string[];
    return messages.length ? (
        <div
            role="alert"
            className="space-y-1 rounded-lg border border-destructive/40 p-4"
        >
            {[...new Set(messages)].map((message) => (
                <InputError key={message} message={message} />
            ))}
        </div>
    ) : null;
}

export function Field({
    label,
    id,
    ...props
}: ComponentProps<typeof Input> & { label: string; id: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input id={id} {...props} />
        </div>
    );
}
