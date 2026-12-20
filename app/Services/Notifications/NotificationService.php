<?php

namespace App\Services\Notifications;

use App\Models\DeviceToken;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public function __construct(private readonly PushSender $push) {}

    /**
     * Persist an in-app notification and mirror it to the employee's devices.
     *
     * @param  array<string, mixed>  $data
     */
    public function send(Employee|User|null $recipient, string $title, string $body, string $type = 'info', array $data = [], bool $push = true): ?DatabaseNotification
    {
        $user = $recipient instanceof Employee ? $recipient->user : $recipient;

        if ($user === null) {
            return null;
        }

        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => array_merge($data, [
                'title' => $title,
                'body' => $body,
                'type' => $type,
            ]),
        ]);

        if ($push) {
            $this->pushTo($user, $title, $body, $type, $data);
        }

        return $notification;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function pushTo(User $user, string $title, string $body, string $type = 'info', array $data = []): int
    {
        try {
            $tokens = DeviceToken::query()->where('user_id', $user->id)->get();

            if ($tokens->isEmpty()) {
                return 0;
            }

            $tokens->each(fn (DeviceToken $token) => $token->forceFill(['last_seen_at' => now()])->saveQuietly());

            return $this->push->send($tokens, $title, $body, array_merge($data, ['type' => $type]));
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }
}
