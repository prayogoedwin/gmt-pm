<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Epic;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Support\MobileAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        abort_unless(MobileAccess::canViewProject($project), 403, 'Project ini tidak bisa dibuka.');
        abort_unless($request->user()->can('create_ticket'), 403, 'Anda tidak punya izin membuat tiket.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'ticket_status_id' => ['required', 'integer'],
            'priority_id' => ['nullable', 'integer'],
            'epic_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['integer'],
        ]);

        $status = TicketStatus::query()
            ->where('project_id', $project->id)
            ->whereKey($data['ticket_status_id'])
            ->first();
        abort_unless($status !== null, 422, 'Status tidak ada di project ini.');

        if (! empty($data['priority_id'])) {
            abort_unless(TicketPriority::query()->whereKey($data['priority_id'])->exists(), 422, 'Prioritas tidak ditemukan.');
        }

        if (! empty($data['epic_id'])) {
            $epicExists = Epic::query()
                ->where('project_id', $project->id)
                ->whereKey($data['epic_id'])
                ->exists();
            abort_unless($epicExists, 422, 'Epic tidak ada di project ini.');
        }

        $ticket = Ticket::query()->create([
            'project_id' => $project->id,
            'ticket_status_id' => $status->id,
            'priority_id' => $data['priority_id'] ?? null,
            'epic_id' => $data['epic_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $memberIds = $project->members()->pluck('users.id')->all();
        $requested = collect($data['assignees'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $validAssignees = $requested->filter(fn (int $id) => in_array($id, $memberIds, true))->values()->all();

        if ($validAssignees === [] && in_array($request->user()->id, $memberIds, true)) {
            $validAssignees = [$request->user()->id];
        }

        $ticket->assignees()->sync($validAssignees);

        return $this->show($ticket);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($ticket);
        $ticket->load([
            'status',
            'priority',
            'epic',
            'assignees:id,name',
            'creator:id,name',
            'comments.user:id,name',
            'project.ticketStatuses',
        ]);

        return response()->json($this->payload($ticket));
    }

    public function update(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($ticket);

        $data = $request->validate([
            'ticket_status_id' => ['required', 'integer'],
        ]);

        $status = TicketStatus::query()
            ->where('project_id', $ticket->project_id)
            ->whereKey($data['ticket_status_id'])
            ->first();

        abort_unless($status !== null, 422, 'Status tidak ada di project ini.');

        $ticket->update(['ticket_status_id' => $status->id]);

        return $this->show($ticket);
    }

    public function comment(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($ticket);

        $data = $request->validate([
            'comment' => ['required', 'string', 'max:5000'],
        ]);

        TicketComment::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'comment' => $data['comment'],
        ]);

        return $this->show($ticket);
    }

    private function authorizeTicket(Ticket $ticket): void
    {
        $ticket->loadMissing('project');
        abort_unless(
            $ticket->project && MobileAccess::canViewProject($ticket->project),
            403,
            'Tiket ini tidak bisa dibuka.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'uuid' => $ticket->uuid,
            'name' => $ticket->name,
            'description' => trim(html_entity_decode(strip_tags((string) $ticket->description))),
            'start_date' => optional($ticket->start_date)->toDateString(),
            'due_date' => optional($ticket->due_date)->toDateString(),
            'project' => [
                'id' => $ticket->project->id,
                'name' => $ticket->project->name,
            ],
            'status' => $ticket->status ? [
                'id' => $ticket->status->id,
                'name' => $ticket->status->name,
                'color' => $ticket->status->color,
            ] : null,
            'priority' => $ticket->priority ? [
                'name' => $ticket->priority->name,
                'color' => $ticket->priority->color,
            ] : null,
            'epic' => $ticket->epic ? [
                'id' => $ticket->epic->id,
                'name' => $ticket->epic->name,
            ] : null,
            'creator' => $ticket->creator ? [
                'id' => $ticket->creator->id,
                'name' => $ticket->creator->name,
            ] : null,
            'assignees' => $ticket->assignees->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
            ])->values(),
            'statuses' => $ticket->project->ticketStatuses
                ->sortBy('sort_order')
                ->values()
                ->map(fn ($status) => [
                    'id' => $status->id,
                    'name' => $status->name,
                    'color' => $status->color,
                ]),
            'comments' => $ticket->comments->map(fn (TicketComment $comment) => [
                'id' => $comment->id,
                'comment' => $comment->comment,
                'created_at' => optional($comment->created_at)->toIso8601String(),
                'user' => $comment->user ? [
                    'id' => $comment->user->id,
                    'name' => $comment->user->name,
                ] : null,
            ])->values(),
        ];
    }
}
