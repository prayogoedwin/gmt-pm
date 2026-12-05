<?php

namespace App\Services;

use App\Models\AppVersion;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketStatus;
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

    public function notifyStatusChanged(Ticket $ticket, ?int $actorId, mixed $fromStatusId, mixed $toStatusId): void
    {
        $to = TicketStatus::query()->find($toStatusId);

        if ($to === null) {
            return;
        }

        $from = $fromStatusId ? TicketStatus::query()->find($fromStatusId) : null;
        $actor = $actorId ? User::query()->find($actorId) : null;
        $actorName = $actor?->name ?? 'Seseorang';

        $ticket->loadMissing('project');

        if ($ticket->project === null) {
            return;
        }

        $members = $ticket->project->members()
            ->when($actorId, fn ($query) => $query->where('users.id', '!=', $actorId))
            ->get();

        $message = $from
            ? "{$actorName} memindahkan tiket {$ticket->name} dari {$from->name} ke {$to->name}."
            : "{$actorName} mengubah status tiket {$ticket->name} menjadi {$to->name}.";

        foreach ($members as $member) {
            $this->storeAndPush($member, 'status_changed', 'Status tiket berubah', $message, [
                'ticket_id' => $ticket->id,
                'from_status' => $from?->name,
                'to_status' => $to->name,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
            ]);
        }
    }

    public function notifyProjectMemberAdded(Project $project, User $member, ?User $actor): void
    {
        if ($actor !== null && $actor->id === $member->id) {
            return;
        }

        $actorName = $actor?->name ?? 'Seseorang';

        $this->storeAndPush($member, 'project_member_added', 'Kamu masuk project', "{$actorName} menambahkan kamu ke project {$project->name}.", [
            'project_id' => $project->id,
            'project_name' => $project->name,
            'actor_id' => $actor?->id,
            'actor_name' => $actorName,
        ]);
    }

    /**
     * @return array{users: int, sent: int, failed: int, reason: string|null}
     */
    public function notifyMandatoryUpdate(AppVersion $version): array
    {
        $url = route('app-versions.public', $version);
        $userIds = DeviceToken::query()->distinct()->pluck('user_id');
        $users = User::query()->whereIn('id', $userIds)->get();
        $sent = 0;
        $failed = 0;
        $reason = $users->isEmpty() ? 'device' : null;

        foreach ($users as $user) {
            $result = $this->storeAndPush(
                $user,
                'app_update',
                'Update wajib',
                'Versi '.$version->version.' siap diunduh. Ketuk notifikasi ini untuk membuka halaman unduh.',
                [
                    'url' => $url,
                    'version' => $version->version,
                    'version_code' => $version->version_code,
                ],
            );

            $sent += $result['sent'];
            $failed += $result['failed'];
            $reason ??= $result['reason'];
        }

        return [
            'users' => $users->count(),
            'sent' => $sent,
            'failed' => $failed,
            'reason' => $sent > 0 ? null : $reason,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function notifyUser(User $user, string $type, string $title, string $message, array $data = []): void
    {
        $this->storeAndPush($user, $type, $title, $message, $data);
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