<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notifyCommentAdded(TicketComment $comment): void
    {
        $ticket = $comment->ticket;
        $commenter = $comment->user;
        
        $usersToNotify = $this->getUsersToNotifyForComment($ticket, $commenter);
        
        foreach ($usersToNotify as $user) {
            $this->storeAndPush($user, 'comment_added', 'Komentar baru', "{$commenter->name} menulis komentar di tiket {$ticket->name}.", [
                'ticket_id' => $ticket->id,
                'comment_id' => $comment->id,
                'commenter_id' => $commenter->id,
                'commenter_name' => $commenter->name,
            ]);
        }
    }

    public function notifyCommentUpdated(TicketComment $comment): void
    {
        $ticket = $comment->ticket;
        $commenter = $comment->user;
        
        $usersToNotify = $this->getUsersToNotifyForComment($ticket, $commenter);
        
        foreach ($usersToNotify as $user) {
            $this->storeAndPush($user, 'comment_updated', 'Komentar diubah', "{$commenter->name} mengubah komentar di tiket {$ticket->name}.", [
                'ticket_id' => $ticket->id,
                'comment_id' => $comment->id,
                'commenter_id' => $commenter->id,
                'commenter_name' => $commenter->name,
            ]);
        }
    }

    /**
     * @return array{status: string, title: string, body: string}
     */
    public function sendTest(User $user): array
    {
        $result = $this->storeAndPush(
            $user,
            'test',
            'Notifikasi percobaan',
            'Ini pesan uji dari GMT-PM. Kalau muncul di HP, push notification sudah jalan.',
            [],
        );

        return match ($result['reason']) {
            'credentials' => [
                'status' => 'warning',
                'title' => 'Tersimpan, push belum aktif',
                'body' => 'Notifikasi masuk di aplikasi, tetapi server belum bisa mengirim push.',
            ],
            'device' => [
                'status' => 'warning',
                'title' => 'Tersimpan, HP belum terdaftar',
                'body' => $user->name.' belum login di aplikasi Android, jadi tidak ada perangkat untuk push.',
            ],
            'failed' => [
                'status' => 'danger',
                'title' => 'Push gagal',
                'body' => 'Notifikasi tersimpan, tetapi Firebase menolak pengiriman.',
            ],
            default => [
                'status' => 'success',
                'title' => 'Notifikasi terkirim',
                'body' => 'Push terkirim ke '.$result['sent'].' perangkat '.$user->name.'.',
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{devices: int, sent: int, failed: int, reason: string|null}
     */
    private function storeAndPush(User $user, string $type, string $title, string $message, array $data): array
    {
        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);

        try {
            return app(FcmClient::class)->sendToUser($user, $notification);
        } catch (\Throwable $exception) {
            report($exception);

            return ['devices' => 0, 'sent' => 0, 'failed' => 0, 'reason' => 'failed'];
        }
    }

    private function getUsersToNotifyForComment(Ticket $ticket, User $commenter): Collection
    {
        $usersToNotify = collect();
        
        if ($ticket->creator && $ticket->creator->id !== $commenter->id) {
            $usersToNotify->push($ticket->creator);
        }
        
        $assignedUsers = $ticket->assignees()->where('users.id', '!=', $commenter->id)->get();
        $usersToNotify = $usersToNotify->merge($assignedUsers);
        
        $commenters = $ticket->comments()
            ->with('user')
            ->where('user_id', '!=', $commenter->id)
            ->get()
            ->pluck('user')
            ->unique('id');
        $usersToNotify = $usersToNotify->merge($commenters);
        
        return $usersToNotify->unique('id');
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $notification = Notification::where('id', $notificationId)
            ->where('user_id', $userId)
            ->first();
            
        if ($notification) {
            $notification->markAsRead();
            return true;
        }
        
        return false;
    }

    public function markAllAsRead(int $userId): void
    {
        Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}