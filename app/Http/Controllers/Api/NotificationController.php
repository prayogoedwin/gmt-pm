<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $notifications = Notification::query()
            ->where('user_id', auth()->id())
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Notification $notification) => $this->payload($notification));

        return response()->json(['data' => $notifications]);
    }

    public function read(Notification $notification, NotificationService $service): JsonResponse
    {
        abort_unless($notification->user_id === auth()->id(), 403);
        $service->markAsRead($notification->id, auth()->id());
        $notification->refresh();

        return response()->json($this->payload($notification));
    }

    public function readAll(NotificationService $service): JsonResponse
    {
        $service->markAllAsRead(auth()->id());

        return response()->json(['message' => 'Semua notifikasi dibaca.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'read_at' => optional($notification->read_at)->toIso8601String(),
            'created_at' => optional($notification->created_at)->toIso8601String(),
            'data' => $notification->data ?? [],
        ];
    }
}
