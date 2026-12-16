import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';
import { toast } from 'sonner';
import { Ticket } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { home, login, logout } from '@/routes';
import { index as bookings } from '@/routes/bookings';
import { index as organize } from '@/routes/organizer/events';
import { index as teams } from '@/routes/teams';
import { edit as profile } from '@/routes/profile';

export default function TicketingLayout({ children }: { children: ReactNode }) {
    const { auth, currentTeam } = usePage().props;
    useFlashToast();
    useEffect(
        () =>
            router.on('networkError', (event) => {
                event.preventDefault();
                toast.error(
                    'Нет связи с сервером. Проверьте подключение и повторите действие.',
                );
            }),
        [],
    );
    return (
        <div className="min-h-svh bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-background focus:p-4"
            >
                К содержимому
            </a>
            <header className="border-b bg-muted/30">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-5 sm:px-8">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 text-lg font-semibold"
                    >
                        <Ticket aria-hidden="true" />
                        Хомик · Арена
                    </Link>
                    <nav
                        aria-label="Основная навигация"
                        className="flex flex-wrap items-center gap-x-5 gap-y-3 text-sm"
                    >
                        <Link href={home()} className="hover:underline">
                            Афиша
                        </Link>
                        {auth.user ? (
                            <>
                                <Link
                                    href={bookings()}
                                    className="hover:underline"
                                >
                                    Мои бронирования
                                </Link>
                                {currentTeam &&
                                    ['owner', 'admin'].includes(
                                        currentTeam.role ?? '',
                                    ) && (
                                        <Link
                                            href={organize(currentTeam.slug)}
                                            className="hover:underline"
                                        >
                                            Организатор
                                        </Link>
                                    )}
                                <Link
                                    href={teams()}
                                    className="hover:underline"
                                >
                                    Команды
                                </Link>
                                <Link
                                    href={profile()}
                                    className="hover:underline"
                                >
                                    Аккаунт
                                </Link>
                                <Link
                                    href={logout()}
                                    as="button"
                                    className="hover:underline"
                                >
                                    Выйти
                                </Link>
                            </>
                        ) : (
                            <Button asChild size="sm">
                                <Link href={login()}>Войти</Link>
                            </Button>
                        )}
                    </nav>
                </div>
            </header>
            <main
                id="main"
                className="mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-12"
            >
                {children}
            </main>
            <footer className="mx-auto max-w-6xl border-t px-4 py-6 text-sm text-muted-foreground sm:px-8">
                Хомик · Арена. Бесплатные билеты, свободная рассадка.
            </footer>
        </div>
    );
}
