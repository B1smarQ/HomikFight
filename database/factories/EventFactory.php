<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['team_id' => Team::factory(), 'title' => fake()->sentence(3), 'description' => fake()->paragraph(),
            'venue' => 'Арена', 'address' => 'Саратов, ул. Садовая, 12', 'starts_at' => now()->addDay(),
            'starts_on' => now()->addDay()->toDateString(), 'ends_at' => now()->addDay()->addHours(2),
            'timezone' => 'UTC', 'capacity' => 50, 'status' => 'draft'];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }
}
