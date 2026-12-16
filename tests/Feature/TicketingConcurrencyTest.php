<?php

use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\CreateBooking;
use App\Actions\Tickets\CheckTicket;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function withTicketDatabase(Closure $test): void
{
    $previous = config('database.default');
    $path = tempnam(sys_get_temp_dir(), 'homik-race-');
    config(['database.connections.race' => [...config('database.connections.sqlite'), 'database' => $path]]);
    try {
        Artisan::call('migrate', ['--database' => 'race', '--force' => true, '--no-interaction' => true]);
        DB::setDefaultConnection('race');
        $test();
    } finally {
        DB::purge('race');
        DB::setDefaultConnection($previous);
        unlink($path);
    }
}

/** @param list<Closure(): string> $jobs
 * @return list<string>
 */
function ticketRace(array $jobs): array
{
    $workers = [];
    foreach ($jobs as $job) {
        [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $pid = pcntl_fork();
        if ($pid === -1) {
            throw new RuntimeException('Cannot fork the concurrency test worker.');
        }
        if ($pid === 0) {
            fclose($parent);
            DB::purge('race');
            fwrite($child, "ready\n");
            fgets($child);
            try {
                $result = $job();
            } catch (ValidationException) {
                $result = 'refused';
            } catch (Throwable $exception) {
                $result = 'error: '.$exception->getMessage();
            }
            fwrite($child, json_encode($result)."\n");
            fclose($child);
            exit(0);
        }
        fclose($child);
        stream_set_timeout($parent, 20);
        $workers[] = [$pid, $parent];
    }
    foreach ($workers as [$pid, $socket]) {
        expect(trim(fgets($socket)))->toBe('ready');
    }
    foreach ($workers as [$pid, $socket]) {
        fwrite($socket, "go\n");
    }
    $results = [];
    foreach ($workers as [$pid, $socket]) {
        $results[] = json_decode(fgets($socket), true, flags: JSON_THROW_ON_ERROR);
        fclose($socket);
        pcntl_waitpid($pid, $status);
        expect(pcntl_wexitstatus($status))->toBe(0);
    }

    return $results;
}

test('only one simultaneous booking can claim the last seat on the configured SQLite engine', function () {
    withTicketDatabase(function () {
        $event = Event::factory()->published()->create(['capacity' => 1]);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $jobs = [];
        foreach ([$first, $second] as $user) {
            $jobs[] = fn () => (string) app(CreateBooking::class)->handle($user, $event, 1, (string) Str::uuid())->id;
        }

        $results = ticketRace($jobs);

        expect(array_filter($results, fn ($result) => $result === 'refused'))->toHaveCount(1);
        expect(Booking::count())->toBe(1);
        expect(Ticket::count())->toBe(1);
        expect($event->availableTickets())->toBe(0);
    });
})->skip(! function_exists('pcntl_fork'), 'Requires PCNTL for independent database processes.');

test('simultaneous retries of one request produce one booking', function () {
    withTicketDatabase(function () {
        $event = Event::factory()->published()->create(['capacity' => 10]);
        $user = User::factory()->create();
        $key = (string) Str::uuid();
        $job = fn () => (string) app(CreateBooking::class)->handle($user, $event, 3, $key)->id;

        $results = ticketRace([$job, $job]);

        expect($results[0])->toBe($results[1]);
        expect(Booking::count())->toBe(1);
        expect(Ticket::count())->toBe(3);
        expect($event->availableTickets())->toBe(7);
    });
})->skip(! function_exists('pcntl_fork'), 'Requires PCNTL for independent database processes.');

test('simultaneous check-ins register exactly one entrance', function () {
    withTicketDatabase(function () {
        $owner = User::factory()->create();
        $event = Event::factory()->published()->create(['team_id' => $owner->current_team_id, 'starts_at' => now()->addMinutes(30)]);
        $ticket = app(CreateBooking::class)->handle(User::factory()->create(), $event, 1, (string) Str::uuid())->tickets()->sole();
        $job = fn () => app(CheckTicket::class)->handle($event, $ticket->code, $owner, true)['status'];

        $results = ticketRace([$job, $job]);
        sort($results);

        expect($results)->toBe(['checked_in', 'used']);
        expect($ticket->fresh()->status)->toBe('used');
        expect($ticket->fresh()->checked_in_by)->toBe($owner->id);
    });
})->skip(! function_exists('pcntl_fork'), 'Requires PCNTL for independent database processes.');

test('simultaneous booking cancellations return the seats once', function () {
    withTicketDatabase(function () {
        $event = Event::factory()->published()->create(['capacity' => 3]);
        $booking = app(CreateBooking::class)->handle(User::factory()->create(), $event, 3, (string) Str::uuid());
        $job = function () use ($booking): string {
            app(CancelBooking::class)->handle($booking);

            return 'cancelled';
        };

        expect(ticketRace([$job, $job]))->toBe(['cancelled', 'cancelled']);
        expect($event->availableTickets())->toBe(3);
        expect(Ticket::where('status', 'cancelled')->count())->toBe(3);
    });
})->skip(! function_exists('pcntl_fork'), 'Requires PCNTL for independent database processes.');
