<?php

declare(strict_types=1);

namespace App\Actions\PollOptions;

use App\Actions\Polls\LogPollActivity;
use App\Enums\PollActivityEvent;
use App\Exceptions\PollOptionsAreImmutable;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReorderPollOptions
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * Display order only; it has no effect on scoring. Any option not named in
     * the request keeps its relative place after the ones that were.
     *
     * @param  array<int, int>  $optionIds
     *
     * @throws PollOptionsAreImmutable
     */
    public function handle(Poll $poll, array $optionIds, User $actor): void
    {
        DB::transaction(function () use ($poll, $optionIds, $actor): void {
            if ($poll->status->acceptsBallots() || $poll->hasPublishedResults()) {
                throw new PollOptionsAreImmutable;
            }

            $ownedIds = $poll->options()->pluck('id')->all();
            $ordered = array_values(array_intersect(array_map('intval', $optionIds), $ownedIds));
            $remaining = array_values(array_diff($ownedIds, $ordered));

            foreach ([...$ordered, ...$remaining] as $index => $optionId) {
                $poll->options()->whereKey($optionId)->update(['position' => $index + 1]);
            }

            $this->log->handle($poll, PollActivityEvent::OptionsReordered, $actor, metadata: [
                'poll_option_ids' => $ordered,
            ]);
        });
    }
}
