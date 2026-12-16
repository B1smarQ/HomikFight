<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\Events\CancelEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Events\SaveEventRequest;
use App\Models\Event;
use App\Models\Hamster;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Team $team): Response
    {
        Gate::authorize('manage', [Event::class, $team]);

        return Inertia::render('organizer/events/index', ['team' => $team,
            'events' => Event::where('team_id', $team->id)->orderByDesc('starts_at')->orderByDesc('id')->paginate(15)]);
    }

    public function create(Team $team): Response
    {
        Gate::authorize('manage', [Event::class, $team]);

        return Inertia::render('organizer/events/edit', ['team' => $team, 'event' => null,
            'hamsters' => Hamster::where('team_id', $team->id)->orderBy('name')->get()]);
    }

    public function store(SaveEventRequest $request, Team $team): RedirectResponse
    {
        $event = DB::transaction(function () use ($request, $team) {
            $data = $this->draftData($request);
            $event = Event::create([...$data, 'team_id' => $team->id, 'status' => 'draft']);
            $this->saveBouts($event, $request);

            return $event;
        }, 5);

        return to_route('organizer.events.edit', [$team, $event]);
    }

    public function edit(Team $team, Event $event): Response
    {
        $this->authorizeEvent($team, $event);

        return Inertia::render('organizer/events/edit', ['team' => $team, 'event' => $event->load('bouts'),
            'hamsters' => Hamster::where('team_id', $team->id)->orderBy('name')->get()]);
    }

    public function update(SaveEventRequest $request, Team $team, Event $event): RedirectResponse
    {
        $this->authorizeEvent($team, $event);
        DB::transaction(function () use ($request, $event) {
            $event->lockForBooking();
            if ($event->status === 'cancelled') {
                throw ValidationException::withMessages(['event' => 'Отменённое мероприятие нельзя изменить.']);
            }
            if ($event->status === 'published') {
                if ($request->safe()->has('title') || $request->integer('capacity') < $event->capacity) {
                    throw ValidationException::withMessages(['capacity' => 'После публикации можно менять только описание и увеличивать вместимость.']);
                }
                $event->update($request->safe()->only(['description', 'capacity']));
            } else {
                $event->update($this->draftData($request));
                $this->saveBouts($event, $request);
            }
        }, 5);

        return back();
    }

    public function publish(Team $team, Event $event): RedirectResponse
    {
        $this->authorizeEvent($team, $event);
        DB::transaction(function () use ($event) {
            $event->lockForBooking();
            if ($event->status !== 'draft' || ! $event->starts_at->isFuture() || $event->ends_at <= $event->starts_at
                || $event->capacity < 1 || ! $event->bouts()->exists()) {
                throw ValidationException::withMessages(['event' => 'Для публикации нужен черновик с будущей датой, положительной вместимостью и хотя бы одним боем.']);
            }
            $event->update(['status' => 'published']);
        }, 5);

        return back();
    }

    public function cancel(Request $request, Team $team, Event $event, CancelEvent $cancel): RedirectResponse
    {
        $this->authorizeEvent($team, $event);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']], ['required' => 'Укажите причину отмены.', 'max' => 'Сократите причину до 2000 символов.']);
        $cancel->handle($event, $data['reason']);

        return back();
    }

    public function destroy(Team $team, Event $event): RedirectResponse
    {
        $this->authorizeEvent($team, $event);
        DB::transaction(function () use ($event) {
            $event->lockForBooking();
            if ($event->status !== 'draft') {
                throw ValidationException::withMessages(['event' => 'Удалить можно только черновик.']);
            }
            $event->delete();
        }, 5);

        return to_route('organizer.events.index', $team);
    }

    public function show(Request $request, Team $team, Event $event): Response
    {
        $this->authorizeEvent($team, $event);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $bookings = $event->bookings()->with('user')->when($filters['search'] ?? null, fn ($query, $search) => $query
            ->where(fn ($query) => $query->where('number', 'like', '%'.$search.'%')
                ->orWhereHas('user', fn ($query) => $query->where('email', 'like', '%'.$search.'%'))))
            ->latest('id')->paginate(20)->withQueryString();
        $counts = DB::table('tickets')->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->where('bookings.event_id', $event->id)->selectRaw('tickets.status, count(*) as total')->groupBy('tickets.status')->pluck('total', 'status');

        return Inertia::render('organizer/events/show', ['team' => $team, 'event' => $event, 'bookings' => $bookings, 'filters' => $filters,
            'stats' => ['valid' => (int) ($counts['valid'] ?? 0), 'used' => (int) ($counts['used'] ?? 0),
                'available' => $event->availableTickets(), 'cancelled' => $event->bookings()->where('status', 'cancelled')->count()]]);
    }

    private function authorizeEvent(Team $team, Event $event): void
    {
        abort_unless($event->team_id === $team->id, 404);
        Gate::authorize('manage', [Event::class, $team]);
    }

    /** @return array<string, mixed> */
    private function draftData(SaveEventRequest $request): array
    {
        $data = $request->safe()->except('bouts');
        foreach (['starts_at', 'ends_at'] as $field) {
            $local = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data[$field], $data['timezone']);
            if (! $local || $local->format('Y-m-d\TH:i') !== $data[$field]) {
                throw ValidationException::withMessages([$field => 'В этом часовом поясе указанное местное время не существует.']);
            }
            $data[$field] = $local->utc();
        }
        if (! $data['starts_at']->isFuture() || $data['ends_at'] <= $data['starts_at']) {
            throw ValidationException::withMessages(['starts_at' => 'Начало должно быть в будущем, окончание — позже начала.']);
        }
        $data['starts_on'] = $data['starts_at']->setTimezone($data['timezone'])->toDateString();

        return $data;
    }

    private function saveBouts(Event $event, SaveEventRequest $request): void
    {
        $bouts = $request->bouts();
        $ids = collect($bouts)->flatMap(fn ($bout) => [$bout['first_hamster_id'], $bout['second_hamster_id']])->unique();
        $hamsters = Hamster::where('team_id', $event->team_id)->whereIn('id', $ids)->lockForUpdate()->get();
        if ($hamsters->count() !== $ids->count()) {
            throw ValidationException::withMessages(['bouts' => 'Участник программы удалён. Выберите хомяков ещё раз.']);
        }
        $event->bouts()->delete();
        foreach ($bouts as $index => $bout) {
            $event->bouts()->create([...$bout, 'position' => $index + 1]);
        }
    }
}
