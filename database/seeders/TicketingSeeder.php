<?php

namespace Database\Seeders;

use App\Actions\Bookings\CreateBooking;
use App\Enums\TeamRole;
use App\Models\Event;
use App\Models\Hamster;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TicketingSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'organizer@example.com')->first() ?? User::factory()->create(['name' => 'Организатор', 'email' => 'organizer@example.com']);
        $viewer = User::where('email', 'viewer@example.com')->first() ?? User::factory()->create(['name' => 'Зритель', 'email' => 'viewer@example.com']);
        $team = $owner->currentTeam;
        $team->update(['name' => 'Клуб «Хомик»']);
        $owner->switchTeam($team->fresh());
        $admin = User::where('email', 'employee@example.com')->first() ?? User::factory()->create(['name' => 'Сотрудник арены', 'email' => 'employee@example.com']);
        $team->members()->syncWithoutDetaching([$admin->id => ['role' => TeamRole::Admin->value]]);
        $admin->switchTeam($team);
        $first = Hamster::firstOrCreate(['team_id' => $team->id, 'name' => 'Пончик'], ['description' => 'Спокойный тактик с молниеносной реакцией.']);
        $second = Hamster::firstOrCreate(['team_id' => $team->id, 'name' => 'Гречка'], ['description' => 'Любимец публики. Всегда готов к новому раунду.']);
        $third = Hamster::firstOrCreate(['team_id' => $team->id, 'name' => 'Торнадо'], ['description' => 'Энергичный новичок с большим характером.']);
        foreach ([['Вечер на маленькой арене', 1], ['Кубок пушистых чемпионов', 4], ['Субботний турнир', 8]] as [$title, $days]) {
            $start = CarbonImmutable::now('Europe/Saratov')->addDays($days)->setTime(19, 0);
            $event = Event::firstOrCreate(['team_id' => $team->id, 'title' => $title], [
                'description' => 'Знакомьтесь с участниками, выбирайте любимчика и проведите вечер на арене. Билет действует на всю программу. Демонстрационное мероприятие.',
                'venue' => 'Клуб «Хомик»', 'address' => 'Саратов, ул. Садовая, 12',
                'starts_at' => $start->utc(), 'starts_on' => $start->toDateString(), 'ends_at' => $start->addHours(2)->utc(),
                'timezone' => 'Europe/Saratov', 'capacity' => 60, 'status' => 'published',
            ]);
            $event->bouts()->firstOrCreate(['position' => 1], ['first_hamster_id' => $first->id, 'second_hamster_id' => $second->id]);
            $event->bouts()->firstOrCreate(['position' => 2], ['first_hamster_id' => $second->id, 'second_hamster_id' => $third->id]);
            if ($event->starts_at->isFuture() && ! $event->bookings()->where('user_id', $viewer->id)->exists()) {
                app(CreateBooking::class)->handle($viewer, $event, 3, (string) Str::uuid());
            }
        }
    }
}
