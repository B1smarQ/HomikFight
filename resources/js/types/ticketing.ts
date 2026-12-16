export type Organizer = { id: number; slug: string; name: string };
export type Hamster = { id: number; name: string; description: string };
export type Bout = {
    id: number;
    position: number;
    first_hamster_id: number;
    second_hamster_id: number;
    first_hamster: Hamster;
    second_hamster: Hamster;
};
export type ArenaEvent = {
    id: number;
    title: string;
    description: string;
    venue: string;
    address: string;
    starts_at: string;
    ends_at: string;
    timezone: string;
    capacity: number;
    status: 'draft' | 'published' | 'cancelled';
    cancellation_reason: string | null;
    team: Organizer;
    bouts: Bout[];
    occupied?: number | null;
};
export type Ticket = {
    id: number;
    code: string;
    status: 'valid' | 'used' | 'cancelled';
    checked_in_at: string | null;
};
export type Booking = {
    id: number;
    number: string;
    quantity: number;
    status: 'confirmed' | 'cancelled';
    created_at: string;
    cancelled_at: string | null;
    event: ArenaEvent;
    tickets: Ticket[];
    user?: { name: string; email: string } | null;
};
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};
export type TicketResult = {
    status: string;
    message: string;
    code: string;
    checked_in_at: string | null;
    can_check_in: boolean;
};
