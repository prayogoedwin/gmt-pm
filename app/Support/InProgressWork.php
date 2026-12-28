<?php

namespace App\Support;

use App\Models\Ticket;
use App\Models\User;

class InProgressWork
{
    public static function seesEveryone(User $user): bool
    {
        return $user->getRoleNames()->contains(function (string $name): bool {
            $role = strtolower(trim($name));

            return in_array($role, ['super_admin', 'owner', 'qa'], true)
                || str_starts_with($role, 'qa ')
                || str_starts_with($role, 'qa&')
                || str_starts_with($role, 'qa &');
        });
    }

    /**
     * @return list<array{user_id: int, user_name: string, tasks: list<array{id: int, name: string, uuid: string|null, project: string|null, project_id: int|null, status: string|null}>}>
     */
    public static function forViewer(User $viewer): array
    {
        $seesEveryone = self::seesEveryone($viewer);

        $tickets = Ticket::query()
            ->with(['project:id,name', 'status:id,name', 'assignees:id,name'])
            ->whereHas('status', fn ($query) => $query->whereRaw('LOWER(name) in (?, ?)', ['in progress', 'to do']))
            ->whereHas('assignees', function ($query) use ($viewer, $seesEveryone): void {
                if (! $seesEveryone) {
                    $query->where('users.id', $viewer->id);
                }
            })
            ->orderBy('id')
            ->get();

        $people = [];

        foreach ($tickets as $ticket) {
            foreach ($ticket->assignees as $assignee) {
                if (! $seesEveryone && $assignee->id !== $viewer->id) {
                    continue;
                }

                $people[$assignee->id] ??= [
                    'user_id' => $assignee->id,
                    'user_name' => $assignee->name,
                    'tasks' => [],
                ];

                $people[$assignee->id]['tasks'][] = [
                    'id' => $ticket->id,
                    'name' => $ticket->name,
                    'uuid' => $ticket->uuid,
                    'project' => $ticket->project?->name,
                    'project_id' => $ticket->project_id,
                    'status' => $ticket->status?->name,
                ];
            }
        }

        if (! $seesEveryone && ! isset($people[$viewer->id])) {
            $people[$viewer->id] = [
                'user_id' => $viewer->id,
                'user_name' => $viewer->name,
                'tasks' => [],
            ];
        }

        uasort($people, fn (array $left, array $right): int => strcasecmp($left['user_name'], $right['user_name']));

        return array_values($people);
    }
}
