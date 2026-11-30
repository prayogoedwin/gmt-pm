<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketStatus;
use App\Support\MobileAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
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
