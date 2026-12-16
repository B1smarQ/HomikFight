<?php

namespace App\Models;

use Database\Factories\BoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['event_id', 'first_hamster_id', 'second_hamster_id', 'position'])]
class Bout extends Model
{
    /** @use HasFactory<BoutFactory> */
    use HasFactory;

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Hamster, $this> */
    public function firstHamster(): BelongsTo
    {
        return $this->belongsTo(Hamster::class, 'first_hamster_id');
    }

    /** @return BelongsTo<Hamster, $this> */
    public function secondHamster(): BelongsTo
    {
        return $this->belongsTo(Hamster::class, 'second_hamster_id');
    }
}
