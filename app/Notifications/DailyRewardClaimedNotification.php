<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\DailyRewardClaim;
use Illuminate\Notifications\Notification;

/**
 * A daily reward was claimed.
 *
 * Database only and unqueued, for the same reason as an achievement unlock: the
 * claim happens in the reader's own request, so the row must exist before the
 * response renders in order to be shown on screen and filed as read.
 */
class DailyRewardClaimedNotification extends Notification
{
    public function __construct(public readonly DailyRewardClaim $claim) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => NotificationCategory::Points->value,
            'key' => 'notifications.daily_reward_claimed',
            'params' => [
                'day' => $this->claim->streak_day,
                'points' => $this->claim->points,
            ],
            'claim_id' => (int) $this->claim->getKey(),
            'url' => route('dashboard'),
        ];
    }
}
