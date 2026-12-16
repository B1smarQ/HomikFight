<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Events\SaveHamsterRequest;
use App\Models\Bout;
use App\Models\Event;
use App\Models\Hamster;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HamsterController extends Controller
{
    public function index(Team $team): Response
    {
        Gate::authorize('manage', [Event::class, $team]);

        return Inertia::render('organizer/hamsters', ['team' => $team,
            'hamsters' => Hamster::where('team_id', $team->id)->orderBy('name')->paginate(20)]);
    }

    public function store(SaveHamsterRequest $request, Team $team): RedirectResponse
    {
        Hamster::create([...$request->validated(), 'team_id' => $team->id]);

        return back();
    }

    public function update(SaveHamsterRequest $request, Team $team, Hamster $hamster): RedirectResponse
    {
        abort_unless($hamster->team_id === $team->id, 404);
        $hamster->update($request->validated());

        return back();
    }

    public function destroy(Team $team, Hamster $hamster): RedirectResponse
    {
        abort_unless($hamster->team_id === $team->id, 404);
        Gate::authorize('manage', [Event::class, $team]);
        DB::transaction(function () use ($hamster) {
            Hamster::whereKey($hamster->id)->update(['updated_at' => DB::raw('updated_at')]);
            if (Bout::where('first_hamster_id', $hamster->id)->orWhere('second_hamster_id', $hamster->id)->exists()) {
                throw ValidationException::withMessages(['hamster' => 'Хомяк участвует в программе. Удаление невозможно.']);
            }
            $hamster->delete();
        }, 5);

        return back();
    }
}
