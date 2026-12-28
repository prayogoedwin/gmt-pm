<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Ticket;
use App\Support\InProgressWork;
use App\Support\MobileAccess;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $projectIds = MobileAccess::projectsQuery()->pluck('projects.id');
        $tickets = Ticket::query()->whereIn('project_id', $projectIds);

        $todo = (clone $tickets)->whereHas('status', function ($query) {
            $query->whereRaw('LOWER(name) = ?', ['to do']);
        })->count();

        $revision = (clone $tickets)->whereHas('status', function ($query) {
            $query->whereRaw('LOWER(name) = ?', ['revision']);
        })->count();

        return response()->json([
            'projects_count' => $projectIds->count(),
            'tickets_count' => (clone $tickets)->count(),
            'todo_count' => $todo,
            'revision_count' => $revision,
            'unread_notifications' => Notification::query()
                ->where('user_id', auth()->id())
                ->whereNull('read_at')
                ->count(),
            'sees_team' => InProgressWork::seesEveryone(auth()->user()),
            'in_progress' => InProgressWork::forViewer(auth()->user()),
        ]);
    }
}
