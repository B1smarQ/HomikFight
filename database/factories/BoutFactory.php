<?php

namespace Database\Factories;

use App\Models\Bout;
use App\Models\Event;
use App\Models\Hamster;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bout> */
class BoutFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['event_id' => Event::factory(),
            'first_hamster_id' => fn (array $attributes) => Hamster::factory()->create(['team_id' => Event::whereKey($attributes['event_id'])->firstOrFail()->team_id])->id,
            'second_hamster_id' => fn (array $attributes) => Hamster::factory()->create(['team_id' => Event::whereKey($attributes['event_id'])->firstOrFail()->team_id])->id,
            'position' => 1];
    }
}
