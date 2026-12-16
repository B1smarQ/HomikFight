<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'event_id' => Event::factory()->published(), 'quantity' => 1,
            'number' => 'HB-'.Str::upper(Str::random(16)), 'request_key' => (string) Str::uuid(), 'status' => 'confirmed'];
    }
}
