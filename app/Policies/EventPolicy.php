<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;

class EventPolicy
{
    public function manage(User $user, Team $team): bool
    {
        return in_array($user->teamRole($team), [TeamRole::Owner, TeamRole::Admin], true);
    }

    public function view(?User $user, Event $event): bool
    {
        return $event->status !== 'draft' || ($user && $this->manage($user, $event->team));
    }

    public function update(User $user, Event $event): bool
    {
        return $this->manage($user, $event->team);
    }
}
