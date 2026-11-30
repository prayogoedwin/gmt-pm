<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\MobileAccess;
use Illuminate\Http\JsonResponse;

class ProjectController extends Controller
{
    public function index(): JsonResponse
    {
        $projects = MobileAccess::projectsQuery()
            ->withCount('tickets')
            ->get()
            ->map(fn (Project $project) => $this->payload($project));

        return response()->json(['data' => $projects]);
    }

    public function board(Project $project): JsonResponse
    {
        abort_unless(MobileAccess::canViewProject($project), 403, 'Project ini tidak bisa dibuka.');

        $project->load([
            'ticketStatuses' => function ($query) {
                $query->orderBy('sort_order')
                    ->with([
                        'tickets' => function ($tickets) {
                            $tickets->with([
                                'assignees:id,name',
                                'priority:id,name,color',
                            ])->withCount('comments')->latest('id');
                        },
                    ]);
            },
        ]);

        return response()->json([
            'project' => $this->payload($project),
            'columns' => $project->ticketStatuses->map(function ($status) {
                return [
                    'id' => $status->id,
                    'name' => $status->name,
                    'color' => $status->color,
                    'sort_order' => $status->sort_order,
                    'is_completed' => (bool) $status->is_completed,
                    'tickets' => $status->tickets->map(function ($ticket) {
                        return [
                            'id' => $ticket->id,
                            'uuid' => $ticket->uuid,
                            'name' => $ticket->name,
                            'due_date' => optional($ticket->due_date)->toDateString(),
                            'comments_count' => $ticket->comments_count,
                            'priority' => $ticket->priority ? [
                                'name' => $ticket->priority->name,
                                'color' => $ticket->priority->color,
                            ] : null,
                            'assignees' => $ticket->assignees->map(fn ($user) => [
                                'id' => $user->id,
                                'name' => $user->name,
                            ])->values(),
                        ];
                    })->values(),
                ];
            })->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'ticket_prefix' => $project->ticket_prefix,
            'tickets_count' => $project->tickets_count ?? $project->tickets()->count(),
            'progress_percentage' => $project->progress_percentage,
            'start_date' => optional($project->start_date)->toDateString(),
            'end_date' => optional($project->end_date)->toDateString(),
        ];
    }
}
