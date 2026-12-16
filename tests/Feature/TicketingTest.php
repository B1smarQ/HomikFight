<?php

use App\Actions\Bookings\CreateBooking;
use App\Enums\TeamRole;
use App\Models\Booking;
use App\Models\Bout;
use App\Models\Event;
use App\Models\Hamster;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\TicketingSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function ticketBooking(User $user, Event $event, int $quantity = 1): Booking
{
    return app(CreateBooking::class)->handle($user, $event, $quantity, (string) Str::uuid());
}

/** @return array<string, mixed> */
function eventPayload(User $owner): array
{
    $hamsters = Hamster::factory()->count(2)->create(['team_id' => $owner->current_team_id]);

    return ['title' => 'Вечер чемпионов', 'description' => 'Программа вечера', 'venue' => 'Арена', 'address' => 'Садовая, 12',
        'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d\TH:i'),
        'timezone' => 'Europe/Saratov', 'capacity' => 20,
        'bouts' => [['first_hamster_id' => $hamsters[0]->id, 'second_hamster_id' => $hamsters[1]->id]]];
}

test('organizer creates a draft with a program and publishes it in the public catalog', function () {
    $this->freezeTime();
    $owner = User::factory()->create();
    $data = eventPayload($owner);

    $this->actingAs($owner)->post(route('organizer.events.store', $owner->currentTeam), $data)->assertRedirect();
    $event = Event::sole();
    expect($event->status)->toBe('draft');
    expect($event->starts_at->format('H:i'))->toBe(now()->addDay()->subHours(4)->format('H:i'));
    $this->assertDatabaseCount('bouts', 1);
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('events.data', 0));

    $this->post(route('organizer.events.publish', [$owner->currentTeam, $event]))->assertRedirect();

    $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'published']);
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('events.data', 1)->where('events.data.0.title', 'Вечер чемпионов'));
    $this->get(route('events.show', $event))->assertOk();
});

test('three tickets are issued atomically and an identical request returns the same booking', function () {
    $event = Event::factory()->published()->create(['capacity' => 5]);
    $user = User::factory()->create();
    $data = ['quantity' => 3, 'request_key' => (string) Str::uuid()];

    $this->actingAs($user)->post(route('bookings.store', $event), $data)->assertRedirect();
    $booking = Booking::sole();
    $this->post(route('bookings.store', $event), $data)->assertRedirect(route('bookings.show', $booking));

    $this->assertDatabaseCount('bookings', 1);
    $this->assertDatabaseCount('tickets', 3);
    expect($booking->tickets->pluck('code')->unique())->toHaveCount(3);
    expect($event->availableTickets())->toBe(2);
    $this->get(route('bookings.show', $booking))->assertInertia(fn (Assert $page) => $page->has('booking.tickets', 3));
});

test('booking rejects invalid quantities without creating anything', function (mixed $quantity) {
    $event = Event::factory()->published()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('bookings.store', $event), ['quantity' => $quantity, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('quantity');

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('tickets', 0);
})->with([0, -1, 11, 1.5, 'abc', null]);

test('an insufficient inventory rejects the whole booking and reports the current remainder', function () {
    $event = Event::factory()->published()->create(['capacity' => 2]);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('bookings.store', $event), ['quantity' => 3, 'request_key' => (string) Str::uuid()])
        ->assertSessionHasErrors(['quantity' => 'Недостаточно мест. Сейчас доступно: 2.']);

    $this->assertDatabaseCount('bookings', 0);
    expect($event->availableTickets())->toBe(2);
});

test('the ten ticket limit includes all active bookings of the viewer', function () {
    $event = Event::factory()->published()->create();
    $user = User::factory()->create();
    ticketBooking($user, $event, 8);

    $this->actingAs($user)->post(route('bookings.store', $event), ['quantity' => 3, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('quantity');

    $this->assertDatabaseCount('tickets', 8);
});

test('reusing a request key with another payload is refused', function () {
    $event = Event::factory()->published()->create();
    $user = User::factory()->create();
    $booking = ticketBooking($user, $event, 2);

    $this->actingAs($user)->post(route('bookings.store', $event), ['quantity' => 3, 'request_key' => $booking->request_key])->assertSessionHasErrors('quantity');

    $this->assertDatabaseCount('bookings', 1);
    $this->assertDatabaseCount('tickets', 2);
});

test('guests and unverified users cannot book', function () {
    $event = Event::factory()->published()->create();
    $data = ['quantity' => 1, 'request_key' => (string) Str::uuid()];
    $this->post(route('bookings.store', $event), $data)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->unverified()->create())->post(route('bookings.store', $event), $data)->assertRedirect(route('verification.notice'));
    $this->assertDatabaseCount('bookings', 0);
});

test('booking at the start time or after the start is refused', function (int $minutes) {
    $this->freezeTime();
    $event = Event::factory()->published()->create(['starts_at' => now()->subMinutes($minutes)]);

    $this->actingAs(User::factory()->create())->post(route('bookings.store', $event), ['quantity' => 1, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('quantity');

    $this->assertDatabaseCount('tickets', 0);
})->with([0, 1]);

test('cancellation frees seats once and invalidates every ticket including on a replay', function () {
    $user = User::factory()->create();
    $event = Event::factory()->published()->create(['capacity' => 5]);
    $booking = ticketBooking($user, $event, 3);

    $this->actingAs($user)->delete(route('bookings.destroy', $booking))->assertRedirect();
    $this->delete(route('bookings.destroy', $booking))->assertRedirect();
    $this->post(route('bookings.store', $event), ['quantity' => 3, 'request_key' => $booking->request_key])->assertRedirect(route('bookings.show', $booking));

    expect($event->availableTickets())->toBe(5);
    expect($booking->fresh()->status)->toBe('cancelled');
    expect($booking->tickets()->where('status', 'cancelled')->count())->toBe(3);
    $this->assertDatabaseCount('bookings', 1);
});

test('a booking cannot be cancelled if a ticket was used or the event has begun', function (bool $used) {
    $this->freezeTime();
    $user = User::factory()->create();
    $event = Event::factory()->published()->create();
    $booking = ticketBooking($user, $event);
    if ($used) {
        $booking->tickets()->update(['status' => 'used', 'checked_in_at' => now()]);
    } else {
        $event->update(['starts_at' => now()]);
    }

    $this->actingAs($user)->delete(route('bookings.destroy', $booking))->assertSessionHasErrors('booking');

    expect($booking->fresh()->status)->toBe('confirmed');
    expect($event->availableTickets())->toBe(49);
})->with([true, false]);

test('check-in records the employee and time and refuses a repeat without freeing the seat', function () {
    $this->freezeTime();
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id, 'starts_at' => now()->addMinutes(30)]);
    $ticket = ticketBooking(User::factory()->create(), $event)->tickets()->sole();
    $url = route('organizer.tickets.store', [$owner->currentTeam, $event]);

    $this->actingAs($owner)->post($url, ['code' => $ticket->code, 'confirm' => false])->assertSessionHasNoErrors();
    expect($ticket->fresh()->status)->toBe('valid');
    $this->post($url, ['code' => $ticket->code, 'confirm' => true])->assertSessionHasNoErrors();
    expect($ticket->fresh()->status)->toBe('used');
    expect($ticket->fresh()->checked_in_by)->toBe($owner->id);
    expect($ticket->fresh()->checked_in_at->toDateTimeString() === now()->toDateTimeString())->toBeTrue();
    $this->post($url, ['code' => $ticket->code, 'confirm' => true])->assertSessionHasNoErrors();
    expect(session('inertia.flash_data.ticketResult.status'))->toBe('used');
    expect($event->availableTickets())->toBe(49);
});

test('ticket checks distinguish not found wrong event cancelled and outside the admission window', function (string $kind) {
    $this->freezeTime();
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id]);
    $ticket = ticketBooking(User::factory()->create(), $event)->tickets()->sole();
    if ($kind === 'wrong_event') {
        $ticket->booking->update(['event_id' => Event::factory()->published()->create()->id]);
    }
    if ($kind === 'cancelled') {
        $ticket->update(['status' => 'cancelled']);
    }
    $code = $kind === 'not_found' ? 'missing' : $ticket->code;

    $this->actingAs($owner)->post(route('organizer.tickets.store', [$owner->currentTeam, $event]), ['code' => $code, 'confirm' => true])->assertSessionHasNoErrors();

    expect(session('inertia.flash_data.ticketResult.status'))->toBe($kind);
    expect($ticket->fresh()->checked_in_at)->toBeNull();
})->with(['not_found', 'wrong_event', 'cancelled', 'outside_window']);

test('check-in is allowed at opening and refused at the end of the event', function (bool $opening) {
    $this->freezeTime();
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id]);
    $ticket = ticketBooking(User::factory()->create(), $event)->tickets()->sole();
    $this->travelTo($opening ? $event->starts_at->subHour() : $event->ends_at);

    $this->actingAs($owner)->post(route('organizer.tickets.store', [$owner->currentTeam, $event]), ['code' => $ticket->code, 'confirm' => true])->assertSessionHasNoErrors();

    expect($ticket->fresh()->status)->toBe($opening ? 'used' : 'valid');
    expect(session('inertia.flash_data.ticketResult.status'))->toBe($opening ? 'checked_in' : 'outside_window');
})->with([true, false]);

test('event cancellation preserves history invalidates all tickets and blocks booking and admission', function () {
    $this->freezeTime();
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id, 'starts_at' => now()->addMinutes(30)]);
    $booking = ticketBooking(User::factory()->create(), $event, 3);
    $booking->tickets()->first()->update(['status' => 'used', 'checked_in_at' => now(), 'checked_in_by' => $owner->id]);

    $this->actingAs($owner)->post(route('organizer.events.cancel', [$owner->currentTeam, $event]), ['reason' => 'Площадка закрыта'])->assertSessionHasNoErrors();
    $this->post(route('organizer.events.cancel', [$owner->currentTeam, $event]), ['reason' => 'Другая причина'])->assertSessionHasNoErrors();
    $this->post(route('organizer.tickets.store', [$owner->currentTeam, $event]), ['code' => $booking->tickets()->first()->code, 'confirm' => true])->assertSessionHasNoErrors();
    expect(session('inertia.flash_data.ticketResult.status'))->toBe('cancelled');
    $this->post(route('bookings.store', $event), ['quantity' => 1, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('quantity');

    expect($booking->fresh()->status)->toBe('cancelled');
    expect($booking->tickets()->where('status', 'cancelled')->count())->toBe(3);
    expect($event->fresh()->cancellation_reason)->toBe('Площадка закрыта');
    $this->get(route('events.show', $event))->assertOk();
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('events.data', 0));
});

test('viewers cannot read or cancel someone elses booking', function () {
    $event = Event::factory()->published()->create();
    $booking = ticketBooking(User::factory()->create(), $event);

    $this->actingAs(User::factory()->create())->get(route('bookings.show', $booking))->assertNotFound();
    $this->delete(route('bookings.destroy', $booking))->assertNotFound();

    expect($booking->fresh()->status)->toBe('confirmed');
});

test('only owners and admins have event management permissions', function (TeamRole $role, bool $allowed) {
    $owner = User::factory()->create();
    $user = User::factory()->create();
    $owner->currentTeam->members()->attach($user, ['role' => $role]);

    expect(Gate::forUser($user)->allows('manage', [Event::class, $owner->currentTeam]))->toBe($allowed);
})->with([[TeamRole::Owner, true], [TeamRole::Admin, true], [TeamRole::Member, false]]);

test('members cannot manage events hamsters bookings or check-in', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = $owner->currentTeam;
    $team->members()->attach($member, ['role' => TeamRole::Member]);
    $event = Event::factory()->published()->create(['team_id' => $team->id]);
    $hamster = Hamster::factory()->create(['team_id' => $team->id]);
    $this->actingAs($member)->get(route('organizer.events.index', $team))->assertForbidden();
    $this->get(route('organizer.events.show', [$team, $event]))->assertForbidden();
    $this->get(route('organizer.tickets.index', [$team, $event]))->assertForbidden();
    $this->post(route('organizer.tickets.store', [$team, $event]), ['code' => 'x', 'confirm' => true])->assertForbidden();
    $this->delete(route('organizer.hamsters.destroy', [$team, $hamster]))->assertForbidden();
});

test('organizers cannot operate on another teams events hamsters or bookings', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $other->current_team_id]);
    $hamster = Hamster::factory()->create(['team_id' => $other->current_team_id]);
    $booking = ticketBooking($other, $event);
    $ownEvent = Event::factory()->published()->create(['team_id' => $owner->current_team_id]);

    $this->actingAs($owner)->get(route('organizer.events.edit', [$owner->currentTeam, $event]))->assertNotFound();
    $this->get(route('organizer.events.index', $other->currentTeam))->assertForbidden();
    $this->post(route('organizer.events.cancel', [$owner->currentTeam, $event]), ['reason' => 'x'])->assertNotFound();
    $this->delete(route('organizer.hamsters.destroy', [$owner->currentTeam, $hamster]))->assertNotFound();
    $this->get(route('organizer.bookings.show', [$owner->currentTeam, $ownEvent, $booking]))->assertNotFound();
});

test('drafts are hidden and public data contains no attendees or ticket codes', function () {
    $owner = User::factory()->create();
    $draft = Event::factory()->create(['team_id' => $owner->current_team_id]);
    $published = Event::factory()->published()->create();
    $viewer = User::factory()->create();
    $ticket = ticketBooking($viewer, $published)->tickets()->sole();

    $this->get(route('events.show', $draft))->assertNotFound();
    $response = $this->get(route('events.show', $published))->assertOk();
    $response->assertDontSee($ticket->code)->assertDontSee($viewer->email);
    $this->actingAs($owner)->get(route('events.show', $draft))->assertOk();
});

test('published events allow description changes and capacity increases only', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id, 'capacity' => 50]);
    $url = route('organizer.events.update', [$owner->currentTeam, $event]);

    $this->actingAs($owner)->put($url, ['description' => 'Новое описание', 'capacity' => 60])->assertSessionHasNoErrors();
    $this->put($url, ['description' => 'x', 'capacity' => 59])->assertSessionHasErrors('capacity');
    $this->put($url, ['description' => 'x', 'capacity' => 60, 'venue' => 'Другая площадка'])->assertSessionHasErrors('venue');
    $this->delete(route('organizer.events.destroy', [$owner->currentTeam, $event]))->assertSessionHasErrors('event');

    expect($event->fresh()->description)->toBe('Новое описание');
    expect($event->fresh()->capacity)->toBe(60);
    $this->assertModelExists($event);
});

test('a draft without a bout cannot be published but can be deleted', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['team_id' => $owner->current_team_id]);

    $this->actingAs($owner)->post(route('organizer.events.publish', [$owner->currentTeam, $event]))->assertSessionHasErrors('event');
    $this->delete(route('organizer.events.destroy', [$owner->currentTeam, $event]))->assertRedirect(route('organizer.events.index', $owner->currentTeam));

    $this->assertModelMissing($event);
});

test('a bout cannot use the same hamster twice or a hamster from another team', function (bool $foreign) {
    $owner = User::factory()->create();
    $data = eventPayload($owner);
    $data['bouts'][0]['second_hamster_id'] = $foreign ? Hamster::factory()->create()->id : $data['bouts'][0]['first_hamster_id'];

    $this->actingAs($owner)->post(route('organizer.events.store', $owner->currentTeam), $data)->assertSessionHasErrors('bouts.0.second_hamster_id');

    $this->assertDatabaseCount('events', 0);
})->with([true, false]);

test('a hamster used in a program cannot be deleted', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['team_id' => $owner->current_team_id]);
    $bout = Bout::factory()->create(['event_id' => $event->id]);

    $this->actingAs($owner)->delete(route('organizer.hamsters.destroy', [$owner->currentTeam, $bout->firstHamster]))->assertSessionHasErrors('hamster');

    $this->assertModelExists($bout->firstHamster);
});

test('catalog searches filters by the events local date and paginates future published events', function () {
    $this->travelTo('2026-12-16 12:00:00');
    Event::factory()->published()->create(['title' => 'Ночной кубок', 'starts_at' => '2026-12-17 22:00:00', 'starts_on' => '2026-12-18', 'timezone' => 'Europe/Saratov']);
    Event::factory()->published()->count(13)->create();
    Event::factory()->create(['title' => 'Ночной кубок']);
    Event::factory()->published()->create(['starts_at' => now()->subDay()]);

    $this->get(route('home', ['search' => 'ночной', 'date' => '2026-12-18']))->assertInertia(fn (Assert $page) => $page->has('events.data', 1)->where('events.data.0.title', 'Ночной кубок'));
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('events.data', 12)->where('events.total', 14));
});

test('organizer sees statistics and can search attendee bookings', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id]);
    $booking = ticketBooking($viewer, $event, 3);
    $booking->tickets()->first()->update(['status' => 'used']);

    $this->actingAs($owner)->get(route('organizer.events.show', [$owner->currentTeam, $event, 'search' => $viewer->email]))->assertInertia(fn (Assert $page) => $page
        ->has('bookings.data', 1)->where('stats.valid', 2)->where('stats.used', 1)->where('stats.available', 47));
    $this->get(route('organizer.bookings.show', [$owner->currentTeam, $event, $booking]))->assertOk();
});

test('booking and ticket guessing are rate limited', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id]);
    $this->actingAs($owner);
    for ($i = 0; $i < 10; $i++) {
        $this->post(route('bookings.store', $event), ['quantity' => 0])->assertSessionHasErrors();
    }
    $this->post(route('bookings.store', $event), ['quantity' => 1])->assertTooManyRequests();
    for ($i = 0; $i < 60; $i++) {
        $this->post(route('organizer.tickets.store', [$owner->currentTeam, $event]), ['code' => 'missing', 'confirm' => false])->assertRedirect();
    }
    $this->post(route('organizer.tickets.store', [$owner->currentTeam, $event]), ['code' => 'missing', 'confirm' => false])->assertTooManyRequests();
});

test('ticket creation failure rolls back the booking and all inventory changes', function () {
    $event = Event::factory()->published()->create(['capacity' => 3]);
    $user = User::factory()->create();
    $created = 0;
    Ticket::creating(function () use (&$created): void {
        if (++$created === 2) {
            throw new RuntimeException('Simulated storage failure');
        }
    });

    try {
        expect(fn () => ticketBooking($user, $event, 3))->toThrow(RuntimeException::class, 'Simulated storage failure');
    } finally {
        Ticket::flushEventListeners();
    }

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('tickets', 0);
    expect($event->availableTickets())->toBe(3);
});

test('event draft validates required data time order timezone and positive capacity', function (string $field, mixed $value) {
    $this->freezeTime();
    $owner = User::factory()->create();
    $data = eventPayload($owner);
    $data[$field] = $value;

    $this->actingAs($owner)->post(route('organizer.events.store', $owner->currentTeam), $data)->assertSessionHasErrors($field);

    $this->assertDatabaseCount('events', 0);
})->with([
    'empty title' => ['title', ''],
    'empty description' => ['description', ''],
    'empty venue' => ['venue', ''],
    'empty address' => ['address', ''],
    'invalid timezone' => ['timezone', 'Unknown/Zone'],
    'invalid start' => ['starts_at', 'invalid'],
    'past start' => ['starts_at', '2020-01-01T10:00'],
    'end before start' => ['ends_at', '2020-01-01T12:00'],
    'zero capacity' => ['capacity', 0],
    'fractional capacity' => ['capacity', 1.5],
]);

test('cancelled events cannot be edited or republished and events cannot be cancelled after starting', function () {
    $this->freezeTime();
    $owner = User::factory()->create();
    $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id]);
    $this->actingAs($owner)->post(route('organizer.events.cancel', [$owner->currentTeam, $event]), ['reason' => 'Закрыто'])->assertSessionHasNoErrors();

    $this->put(route('organizer.events.update', [$owner->currentTeam, $event]), ['description' => 'x', 'capacity' => 60])->assertSessionHasErrors('event');
    $this->post(route('organizer.events.publish', [$owner->currentTeam, $event]))->assertSessionHasErrors('event');
    $started = Event::factory()->published()->create(['team_id' => $owner->current_team_id, 'starts_at' => now()]);
    $this->post(route('organizer.events.cancel', [$owner->currentTeam, $started]), ['reason' => 'Поздно'])->assertSessionHasErrors('reason');
    expect($started->fresh()->status)->toBe('published');
});

test('viewers without any team can still book and read their tickets', function () {
    $user = User::factory()->create();
    $user->teams()->detach();
    $user->update(['current_team_id' => null]);
    $event = Event::factory()->published()->create();

    $this->actingAs($user)->post(route('bookings.store', $event), ['quantity' => 1, 'request_key' => (string) Str::uuid()])->assertRedirect();
    $this->get(route('bookings.index'))->assertOk();
    $this->get(route('bookings.show', Booking::sole()))->assertOk();
});

test('deleting a viewer account preserves the organizer history and ticket check-in data', function () {
    $viewer = User::factory()->create();
    $employee = User::factory()->create();
    $event = Event::factory()->published()->create();
    $booking = ticketBooking($viewer, $event);
    $ticket = $booking->tickets()->sole();
    $ticket->update(['status' => 'used', 'checked_in_at' => now(), 'checked_in_by' => $employee->id]);

    $this->actingAs($viewer)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect($booking->fresh()->user_id)->toBeNull();
    expect($ticket->fresh()->checked_in_by)->toBe($employee->id);
    expect($event->availableTickets())->toBe(49);
});

test('demonstration data can be seeded twice without duplicate bookings or events', function () {
    $this->seed(TicketingSeeder::class);
    $this->seed(TicketingSeeder::class);

    $this->assertDatabaseCount('events', 3);
    $this->assertDatabaseCount('bookings', 3);
    $this->assertDatabaseCount('tickets', 9);
    $this->assertDatabaseCount('bouts', 6);
});

test('booking rechecks verified email after acquiring the database lock', function () {
    $user = User::factory()->create();
    $event = Event::factory()->published()->create();
    User::whereKey($user->id)->update(['email_verified_at' => null]);

    expect(fn () => ticketBooking($user, $event))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('bookings', 0);
});

test('missing public events show a recoverable Russian error page', function () {
    $this->get(route('events.show', 999999))->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
});
