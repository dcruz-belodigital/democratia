<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Achievements\AchievementDefinition;
use App\Enums\NotificationCategory;
use Illuminate\Notifications\Notification;

/**
 * An achievement was unlocked.
 *
 * Database only, and deliberately not queued: unlocking happens inside the request
 * that caused it, and FlashNotifications needs the row to exist before the response
 * is rendered so it can be shown on screen and filed as already read.
 *
 * No email either. An achievement is a small, pleasant thing that belongs in the
 * interface; posting one to somebody's inbox would be the wrong weight entirely.
 */
class AchievementUnlockedNotification extends Notification
{
    public function __construct(public readonly AchievementDefinition $achievement) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Stores the translation key and its parameters, so the sentence follows a later
     * change of language. The achievement's own name is resolved now rather than
     * stored as a nested key, because it is a parameter of this sentence.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => NotificationCategory::Achievement->value,
            'key' => 'notifications.achievement_unlocked',
            'params' => [
                'achievement' => $this->achievement->name(),
                'points' => $this->achievement->points,
            ],
            'achievement_key' => $this->achievement->key,
            'url' => route('achievements.index'),
        ];
    }
}
