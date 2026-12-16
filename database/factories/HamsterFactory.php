<?php

namespace Database\Factories;

use App\Models\Hamster;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hamster> */
class HamsterFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['team_id' => Team::factory(), 'name' => fake()->firstName(), 'description' => fake()->sentence()];
    }
}
