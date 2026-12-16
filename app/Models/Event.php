<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 */
#[Fillable(['team_id', 'title', 'description', 'venue', 'address', 'starts_on', 'starts_at', 'ends_at', 'timezone', 'capacity', 'status', 'cancellation_reason'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Event $event): void {
            $event->search_title = Str::lower($event->title);
        });
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class)->withTrashed();
    }

    /** @return HasMany<Bout, $this> */
    public function bouts(): HasMany
    {
        return $this->hasMany(Bout::class)->orderBy('position');
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'capacity' => 'integer'];
    }

    /** Acquire the write lock before reading inventory, including on SQLite. */
    public function lockForBooking(): self
    {
        static::whereKey($this->id)->update(['updated_at' => DB::raw('updated_at')]);

        return $this->refresh();
    }

    public function occupiedTickets(): int
    {
        return Ticket::whereHas('booking', fn ($query) => $query->where('event_id', $this->id))
            ->whereIn('status', ['valid', 'used'])->count();
    }

    public function availableTickets(): int
    {
        return max(0, $this->capacity - $this->occupiedTickets());
    }

    public function bookingUnavailableReason(): ?string
    {
        return match (true) {
            $this->status === 'cancelled' => 'Мероприятие отменено.',
            $this->status !== 'published' => 'Мероприятие ещё не опубликовано.',
            now()->greaterThanOrEqualTo($this->starts_at) => 'Мероприятие уже началось.',
            $this->availableTickets() === 0 => 'Свободных мест нет.',
            default => null,
        };
    }
}
