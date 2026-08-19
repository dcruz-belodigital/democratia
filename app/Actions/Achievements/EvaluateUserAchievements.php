<?php

declare(strict_types=1);

namespace App\Actions\Achievements;

use App\Achievements\AchievementRegistry;
use App\Actions\Points\AwardProfileCompletionPoints;
use App\Enums\PointRule;
use App\Enums\PollStatus;
use App\Models\Ballot;
use App\Models\DailyRewardClaim;
use App\Models\Poll;
use App\Models\User;
use App\Queries\Points\LedgerActivity;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * Works out where an account stands on every achievement, and applies it.
 *
 * **The counts come from the points ledger wherever one already exists.** An
 * `option_accepted` transaction means precisely "this person's option reached the
 * ballot in somebody else's poll"; a `winning_option` transaction means precisely
 * "their option won a poll with at least five ballots". Those conditions were written
 * once, in the points rules, and are tested there — recomputing them here would be
 * two implementations of one rule, and they would drift. So the achievements that
 * mirror a point rule count its transactions instead.
 *
 * Where no ledger entry corresponds — ballots, owned polls, streaks — the count is a
 * direct query, and each is a single aggregate rather than a walk.
 *
 * **Evaluation is scoped.** A ballot being finalised has no bearing on how many polls
 * somebody has organised, so callers name the achievements worth re-checking. Nothing
 * scans all seventeen on every request.
 */
class EvaluateUserAchievements
{
    /**
     * Achievement keys grouped by the kind of event that can move them, so a listener
     * can name a group rather than a list.
     */
    public const BALLOT_KEYS = ['first_choice', 'regular_voter', 'dedicated_voter', 'voice_of_the_community'];

    public const POLL_KEYS = ['first_poll', 'poll_organizer', 'community_organizer'];

    public const IDEA_KEYS = ['first_idea', 'popular_idea', 'idea_maker', 'kingmaker'];

    public const COMMUNITY_KEYS = ['early_supporter', 'active_citizen'];

    public const DAILY_KEYS = ['first_claim', 'five_day_streak', 'consistent_citizen'];

    public const PROFILE_KEYS = ['welcome'];

    public function __construct(
        private readonly AchievementRegistry $registry,
        private readonly UpdateAchievementProgress $progress,
        private readonly LedgerActivity $ledger,
    ) {}

    /**
     * @param  array<int, string>|null  $only  keys to re-check; null means all of them
     */
    public function handle(User $user, ?array $only = null, bool $notify = true): void
    {
        $counts = $this->counts($user, $only);

        foreach ($this->registry->active() as $key => $achievement) {
            if ($only !== null && ! in_array($key, $only, true)) {
                continue;
            }

            if (! array_key_exists($key, $counts)) {
                continue;
            }

            $this->progress->handle($user, $achievement, $counts[$key], $notify);
        }
    }

    /**
     * Progress for every achievement in scope.
     *
     * Grouped so that a scoped evaluation runs only the queries it needs: asking about
     * ballots must not cost a poll aggregate.
     *
     * @param  array<int, string>|null  $only
     * @return array<string, int>
     */
    private function counts(User $user, ?array $only): array
    {
        $wants = fn (array $keys): bool => $only === null || array_intersect($keys, $only) !== [];
        $counts = [];

        if ($wants(self::PROFILE_KEYS)) {
            $counts['welcome'] = AwardProfileCompletionPoints::qualifies($user) ? 1 : 0;
        }

        if ($wants(self::BALLOT_KEYS)) {
            $ballots = $this->completedBallots($user);

            $counts['first_choice'] = $ballots;
            $counts['regular_voter'] = $ballots;
            $counts['dedicated_voter'] = $ballots;
            $counts['voice_of_the_community'] = $ballots;
        }

        if ($wants(self::POLL_KEYS)) {
            $completed = $this->completedOwnedPolls($user);

            $counts['first_poll'] = $completed;
            $counts['poll_organizer'] = $completed;
            // The extra condition on the last step: twenty-five polls that between
            // them drew at least five different people, so a run of tiny polls with
            // the same two colleagues does not qualify.
            $counts['community_organizer'] = $this->distinctParticipants($user) >= 5 ? $completed : 0;
        }

        if ($wants(self::IDEA_KEYS)) {
            $accepted = $this->ledger->timesAwarded($user, PointRule::PollOptionAccepted);
            $winning = $this->ledger->timesAwarded($user, PointRule::WinningOption, PointRule::TiedWinningOption);

            $counts['first_idea'] = $accepted;
            $counts['popular_idea'] = $winning;
            $counts['idea_maker'] = $winning;
            $counts['kingmaker'] = $this->winningOptionInLargePoll($user);
        }

        if ($wants(self::COMMUNITY_KEYS)) {
            $counts['early_supporter'] = $this->ledger->timesAwarded($user, PointRule::EarlyParticipationBonus);
            $counts['active_citizen'] = $this->consecutiveActiveWeeks($user);
        }

        if ($wants(self::DAILY_KEYS)) {
            $streak = $this->longestStreak($user);

            $counts['first_claim'] = DailyRewardClaim::query()->whereBelongsTo($user)->exists() ? 1 : 0;
            $counts['five_day_streak'] = $streak;
            $counts['consistent_citizen'] = $streak;
        }

        return $counts;
    }

    /**
     * Ballots that stayed valid to the end: cast by this account in a poll that has
     * since closed. A ballot in a poll still running is not yet a completed one.
     *
     * Archived polls still count. Progress here only ever increases, so archiving one
     * revokes nothing — but it would *stall* somebody: a voter at nine of the ten this
     * achievement wants, whose ninth poll its owner then archives, recounts to eight
     * and spends their tenth ballot getting back to nine. Their record should not move
     * because somebody else tidied up.
     */
    private function completedBallots(User $user): int
    {
        return Ballot::query()
            ->whereHas('participant', fn (Builder $query) => $query->whereBelongsTo($user))
            ->whereHas('poll', fn (Builder $query) => $query->withTrashed()->whereIn('status', [
                PollStatus::Closed->value,
                PollStatus::ResultsPublished->value,
            ]))
            ->count();
    }

    /**
     * Owned polls that completed successfully.
     *
     * Counted from the ledger: a `poll_completed` transaction exists exactly when the
     * poll closed normally with real turnout, which is the condition this achievement
     * wants and which AwardPollCompletionPoints already owns.
     */
    private function completedOwnedPolls(User $user): int
    {
        return $this->ledger->timesAwarded($user, PointRule::PollCompleted);
    }

    /**
     * How many different people have taken part in this owner's completed polls.
     */
    private function distinctParticipants(User $user): int
    {
        return Poll::withTrashed()
            ->where('owner_id', $user->getKey())
            ->whereIn('status', [PollStatus::Closed->value, PollStatus::ResultsPublished->value])
            ->join('participants', 'participants.poll_id', '=', 'polls.id')
            ->whereNotNull('participants.user_id')
            ->whereNot('participants.user_id', $user->getKey())
            ->distinct()
            ->count('participants.user_id');
    }

    /**
     * The hidden achievement: a suggestion of theirs won a poll that drew a real crowd.
     *
     * Ten ballots rather than the five `winning_option` already requires, so it is a
     * genuinely rarer thing and not simply a duplicate of `popular_idea`.
     */
    private function winningOptionInLargePoll(User $user): int
    {
        return $this->ledger->winningOptionsInPollsWithBallots($user, 10);
    }

    /**
     * The longest run of consecutive calendar weeks containing meaningful
     * participation — a completed ballot, or an option that reached a ballot.
     *
     * Both are read from the ledger, which is what makes "meaningful" mean the same
     * thing here as it does in the points rules.
     */
    private function consecutiveActiveWeeks(User $user): int
    {
        $weeks = $this->ledger->activeWeeks($user, PointRule::BallotCompleted, PointRule::PollOptionAccepted);

        return $this->longestRun($weeks, fn (string $week): string => CarbonImmutable::parse($week)
            ->addWeek()
            ->toDateString());
    }

    /**
     * The longest daily-reward streak the account has reached.
     *
     * Read from the claims rather than the cached copy on the account, because the
     * claims are authoritative and this is also what the rebuild command compares
     * against.
     */
    private function longestStreak(User $user): int
    {
        return (int) DailyRewardClaim::query()
            ->whereBelongsTo($user)
            ->max('streak_day');
    }

    /**
     * The longest run of consecutive values in an ordered list, where `next` says what
     * would follow a given value.
     *
     * @param  array<int, string>  $values  sorted ascending, unique
     * @param  callable(string): string  $next
     */
    private function longestRun(array $values, callable $next): int
    {
        $longest = 0;
        $current = 0;
        $previous = null;

        foreach ($values as $value) {
            $current = ($previous !== null && $next($previous) === $value) ? $current + 1 : 1;
            $longest = max($longest, $current);
            $previous = $value;
        }

        return $longest;
    }
}
