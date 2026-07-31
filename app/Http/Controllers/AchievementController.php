<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Achievements\AchievementRegistry;
use App\Queries\Achievements\AchievementProgressQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A person's own achievements.
 *
 * Authenticated and unscoped by design: there is no public profile in Democratia, so
 * there is nobody else's achievement page to look at. The route takes no user
 * parameter, which means there is no identifier to tamper with.
 */
class AchievementController
{
    public function __construct(
        private readonly AchievementRegistry $registry,
        private readonly AchievementProgressQuery $progress,
    ) {}

    public function __invoke(Request $request): View
    {
        $progress = $this->progress->for($request->user());

        return view('achievements.index', [
            'summary' => $this->progress->summarise($progress),
            'progress' => $progress,
            'categories' => $this->registry->byCategory(),
        ]);
    }
}
