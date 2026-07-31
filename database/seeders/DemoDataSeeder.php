<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Ballots\SubmitApprovalBallot;
use App\Actions\Ballots\SubmitRankingBallot;
use App\Data\ApprovalBallotInput;
use App\Data\RankingBallotInput;
use App\Enums\PollInvitationStatus;
use App\Enums\PollOptionMode;
use App\Enums\PollStatus;
use App\Enums\PollVisibility;
use App\Enums\ThemePreference;
use App\Enums\VotingMethod;
use App\Models\Ballot;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\PollOption;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local demonstration data.
 *
 * Never run in production: DatabaseSeeder refuses to call this outside local and
 * testing environments. Credentials are listed in the README.
 */
class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PASSWORD = 'password';

    public function run(): void
    {
        $people = $this->people();

        $this->rankingPollCollectingOptions($people);
        $this->approvalPollTakingVotes($people);
        $this->privatePollWithInvitations($people);
        $this->closedPollAwaitingPublication($people);
        $this->pollWithPublishedResults($people);
    }

    /**
     * @return array<string, User>
     */
    private function people(): array
    {
        $definitions = [
            'ana' => ['Ana Ferreira', 'ana@democratia.test', 'en', ThemePreference::System],
            'rui' => ['Rui Marques', 'rui@democratia.test', 'pt-PT', ThemePreference::Dark],
            'ines' => ['Inês Costa', 'ines@democratia.test', 'pt-PT', ThemePreference::Light],
            'tomas' => ['Tomás Silva', 'tomas@democratia.test', 'en', ThemePreference::System],
            'beatriz' => ['Beatriz Almeida', 'beatriz@democratia.test', 'en', ThemePreference::Dark],
        ];

        $people = [];

        foreach ($definitions as $handle => [$name, $email, $locale, $theme]) {
            $people[$handle] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(self::PASSWORD),
                    'email_verified_at' => CarbonImmutable::now(),
                    'locale' => $locale,
                    'theme' => $theme,
                ],
            );
        }

        return $people;
    }

    /**
     * @param  array<string, User>  $people
     */
    private function rankingPollCollectingOptions(array $people): void
    {
        $now = CarbonImmutable::now();

        $poll = $this->poll($people['ana'], [
            'title' => 'Where should the Democratia team retreat be?',
            'description' => 'Somewhere reachable by train, two nights, late September.',
            'instructions' => 'Propose one place each, then rank every proposal once collection closes.',
            'status' => PollStatus::CollectingOptions,
            'option_mode' => PollOptionMode::OpenToParticipants,
            'voting_method' => VotingMethod::Ranking,
            'published_at' => $now->subDays(2),
            'options_open_at' => $now->subDays(2),
            'options_close_at' => $now->addDays(3),
            'voting_open_at' => $now->addDays(3),
            'voting_close_at' => $now->addDays(7),
        ]);

        $proposals = [
            ['ines', 'Serra da Estrela', 'Three hours by coach from Lisbon, cold nights, excellent walking.'],
            ['tomas', 'Gerês', 'Waterfalls, a lake to swim in, and the best food of the three.'],
            ['beatriz', 'Sintra', 'Forty minutes by train. Cheapest option, easiest to reach, rains often.'],
        ];

        foreach ($proposals as $index => [$handle, $subject, $description]) {
            $participant = $this->participantFor($poll, $people[$handle], $now->subDays(2)->addHours($index));

            $this->option($poll, $subject, $description, $index + 1, $participant);
        }

        // One participant from before accounts were required, so the demo data
        // covers the historical shape as well as the current one.
        $guest = $this->legacyGuestParticipant($poll, 'Visitor from the link', $now->subDay());

        $this->option(
            $poll,
            'Peneda',
            'Suggested before accounts were required: quieter than Gerês, harder to reach.',
            count($proposals) + 1,
            $guest,
        );
    }

    /**
     * @param  array<string, User>  $people
     */
    private function approvalPollTakingVotes(array $people): void
    {
        $now = CarbonImmutable::now();

        $poll = $this->poll($people['rui'], [
            'title' => 'Which two afternoons suit everyone for the weekly review?',
            'description' => 'Approve every afternoon you could reliably attend.',
            'status' => PollStatus::Voting,
            'voting_method' => VotingMethod::Approval,
            'approval_selection_limit' => 2,
            'published_at' => $now->subDays(5),
            'options_open_at' => $now->subDays(5),
            'options_close_at' => $now->subDays(2),
            'voting_open_at' => $now->subDays(2),
            'voting_close_at' => $now->addDays(3),
        ]);

        $options = [];

        foreach (['Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $index => $day) {
            $options[$day] = $this->option(
                $poll,
                $day.' afternoon',
                'Starting at 14:00 on '.$day.', ninety minutes.',
                $index + 1,
            );
        }

        $ballots = [
            'ana' => ['Tuesday', 'Thursday'],
            'ines' => ['Thursday'],
            'tomas' => ['Tuesday', 'Thursday'],
            'beatriz' => ['Wednesday', 'Friday'],
        ];

        $submit = app(SubmitApprovalBallot::class);

        foreach ($ballots as $handle => $days) {
            $participant = $this->participantFor($poll, $people[$handle], $now->subDay());

            $submit->handle($poll, $participant, new ApprovalBallotInput(
                array_map(fn (string $day): int => (int) $options[$day]->getKey(), $days),
            ), $people[$handle]);
        }
    }

    /**
     * @param  array<string, User>  $people
     */
    private function privatePollWithInvitations(array $people): void
    {
        $now = CarbonImmutable::now();

        $poll = $this->poll($people['ines'], [
            'title' => 'Which supplier should we sign with?',
            'description' => 'Board decision. Please read the summaries before ranking.',
            'visibility' => PollVisibility::Private,
            'status' => PollStatus::Voting,
            'anonymous_results' => false,
            'publish_results_automatically' => false,
            'published_at' => $now->subDays(6),
            'options_open_at' => $now->subDays(6),
            'options_close_at' => $now->subDays(3),
            'voting_open_at' => $now->subDays(3),
            'voting_close_at' => $now->addDays(2),
        ]);

        foreach (['ana', 'rui', 'tomas', 'beatriz'] as $handle) {
            PollInvitation::updateOrCreate(
                ['poll_id' => $poll->getKey(), 'user_id' => $people[$handle]->getKey()],
                ['status' => PollInvitationStatus::Pending, 'invited_at' => $now->subDays(6)],
            );
        }

        $options = [];

        $suppliers = [
            ['Northwind Logistics', 'Cheapest per unit, four week lead time, no weekend cover.'],
            ['Atlas Freight', 'Twelve percent dearer, next-day cover, existing contract with us.'],
            ['Meridian Group', 'Mid-priced, strongest sustainability record, unproven at our volume.'],
        ];

        foreach ($suppliers as $index => [$subject, $description]) {
            $options[$subject] = $this->option($poll, $subject, $description, $index + 1);
        }

        // Two of the four invitees have voted; the poll is deliberately left
        // mid-flight so the dashboard shows an outstanding action.
        $rankings = [
            'ana' => ['Atlas Freight' => 1, 'Meridian Group' => 2, 'Northwind Logistics' => 3],
            'rui' => ['Meridian Group' => 1, 'Atlas Freight' => 2, 'Northwind Logistics' => 3],
        ];

        $submit = app(SubmitRankingBallot::class);

        foreach ($rankings as $handle => $ranking) {
            $participant = $this->participantFor($poll, $people[$handle], $now->subDays(2));

            $submit->handle($poll, $participant, new RankingBallotInput(
                collect($ranking)->mapWithKeys(
                    fn (int $rank, string $subject): array => [(int) $options[$subject]->getKey() => $rank],
                )->all(),
            ), $people[$handle]);
        }
    }

    /**
     * @param  array<string, User>  $people
     */
    private function closedPollAwaitingPublication(array $people): void
    {
        $now = CarbonImmutable::now();

        $poll = $this->poll($people['ana'], [
            'title' => 'What should the office coffee budget go on?',
            'description' => 'Voting has closed. Ana will publish the result at the next stand-up.',
            'status' => PollStatus::Closed,
            'voting_method' => VotingMethod::Approval,
            'approval_selection_limit' => 1,
            'publish_results_automatically' => false,
            'published_at' => $now->subDays(12),
            'options_open_at' => $now->subDays(12),
            'options_close_at' => $now->subDays(9),
            'voting_open_at' => $now->subDays(9),
            'voting_close_at' => $now->subDays(1),
        ]);

        $options = [];

        foreach ([
            ['A better grinder', 'One purchase, no recurring cost.'],
            ['Single-origin beans', 'Recurring, roughly double what we spend now.'],
            ['A second kettle', 'Cheap, solves the queue rather than the coffee.'],
        ] as $index => [$subject, $description]) {
            $options[$subject] = $this->option($poll, $subject, $description, $index + 1);
        }

        // Written directly: the domain refuses ballots for a closed poll, which
        // is exactly the guarantee the seeder must not work around.
        $this->recordApprovals($poll, [
            [$people['rui'], 'A better grinder'],
            [$people['ines'], 'Single-origin beans'],
            [$people['tomas'], 'A better grinder'],
            [$people['beatriz'], 'A second kettle'],
        ], $options, $now->subDays(4));
    }

    /**
     * @param  array<string, User>  $people
     */
    private function pollWithPublishedResults(array $people): void
    {
        $now = CarbonImmutable::now();

        $poll = $this->poll($people['tomas'], [
            'title' => 'What should we name the new meeting room?',
            'description' => 'Ranked by preference. The result is final.',
            'status' => PollStatus::ResultsPublished,
            'voting_method' => VotingMethod::Ranking,
            'published_at' => $now->subDays(20),
            'options_open_at' => $now->subDays(20),
            'options_close_at' => $now->subDays(16),
            'voting_open_at' => $now->subDays(16),
            'voting_close_at' => $now->subDays(9),
            'results_published_at' => $now->subDays(9),
        ]);

        $options = [];

        foreach ([
            ['Almada', 'Short, local, easy to say on a call.'],
            ['Tejo', 'Shortest of the three. Already used for a mailing list.'],
            ['Alfama', 'Most distinctive, hardest to spell for our Berlin colleagues.'],
        ] as $index => [$subject, $description]) {
            $options[$subject] = $this->option($poll, $subject, $description, $index + 1);
        }

        $this->recordRankings($poll, [
            [$people['ana'], ['Tejo' => 1, 'Almada' => 2, 'Alfama' => 3]],
            [$people['rui'], ['Tejo' => 1, 'Alfama' => 2, 'Almada' => 3]],
            [$people['ines'], ['Almada' => 1, 'Tejo' => 2, 'Alfama' => 3]],
            [$people['beatriz'], ['Alfama' => 1, 'Tejo' => 2, 'Almada' => 3]],
        ], $options, $now->subDays(12));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function poll(User $owner, array $attributes): Poll
    {
        $poll = Poll::firstOrNew(['title' => $attributes['title']]);

        $poll->forceFill($attributes);
        $poll->owner()->associate($owner);
        $poll->public_id ??= Poll::generatePublicId();
        $poll->timezone ??= config('democratia.default_timezone');
        $poll->visibility ??= PollVisibility::Public;
        $poll->option_mode ??= PollOptionMode::OwnerOnly;
        $poll->voting_method ??= VotingMethod::Ranking;

        // Public demo polls are advertised as well as readable, so a freshly seeded
        // installation has something in its public directory. A private poll is
        // never listed, whatever is asked for here.
        $poll->is_discoverable = (bool) ($attributes['is_discoverable'] ?? $poll->visibility->isPublic());

        $poll->save();

        return $poll;
    }

    /**
     * `submitted_by_name` is written only when there is no account to read the
     * name from, which is the case for the one seeded participant that predates
     * the account requirement. Everything else is attributed by user id.
     */
    private function option(
        Poll $poll,
        string $subject,
        ?string $description,
        int $position,
        ?Participant $participant = null,
    ): PollOption {
        $option = PollOption::firstOrNew([
            'poll_id' => $poll->getKey(),
            'normalized_subject' => PollOption::normalizeSubject($subject),
        ]);

        $submitterId = $participant?->user_id ?? ($participant === null ? $poll->owner_id : null);

        $option->forceFill([
            'poll_id' => $poll->getKey(),
            'subject' => $subject,
            'normalized_subject' => PollOption::normalizeSubject($subject),
            'description' => $description,
            'position' => $position,
            'participant_id' => $participant?->getKey(),
            'submitted_by_user_id' => $submitterId,
            'submitted_by_name' => $submitterId === null ? $participant?->display_name : null,
        ])->save();

        return $option;
    }

    private function participantFor(Poll $poll, User $user, CarbonImmutable $firstSeenAt): Participant
    {
        return Participant::updateOrCreate(
            ['poll_id' => $poll->getKey(), 'user_id' => $user->getKey()],
            ['display_name' => $user->name, 'first_seen_at' => $firstSeenAt],
        );
    }

    /**
     * @param  array<int, array{0: User, 1: string}>  $choices
     * @param  array<string, PollOption>  $options
     */
    private function recordApprovals(Poll $poll, array $choices, array $options, CarbonImmutable $at): void
    {
        foreach ($choices as [$user, $subject]) {
            $ballot = $this->ballotFor($poll, $user, $at);

            $ballot->selections()->updateOrCreate([
                'poll_option_id' => $options[$subject]->getKey(),
            ]);
        }
    }

    /**
     * @param  array<int, array{0: User, 1: array<string, int>}>  $rankings
     * @param  array<string, PollOption>  $options
     */
    private function recordRankings(Poll $poll, array $rankings, array $options, CarbonImmutable $at): void
    {
        foreach ($rankings as [$user, $ranking]) {
            $ballot = $this->ballotFor($poll, $user, $at);

            foreach ($ranking as $subject => $rank) {
                $ballot->preferences()->updateOrCreate(
                    ['poll_option_id' => $options[$subject]->getKey()],
                    ['rank' => $rank],
                );
            }
        }
    }

    private function ballotFor(Poll $poll, User $user, CarbonImmutable $at): Ballot
    {
        $participant = $this->participantFor($poll, $user, $at->subDay());

        return $poll->ballots()->updateOrCreate(
            ['participant_id' => $participant->getKey()],
            ['submitted_at' => $at],
        );
    }

    /**
     * A participant of the shape written before taking part required an account:
     * no user, identified only by the SHA-256 hash of a browser token.
     *
     * The application can no longer create one of these. It is seeded on purpose
     * so a freshly seeded database exercises the historical-data path — the
     * option this participant contributed is still listed and still attributed,
     * and their ballot would still count.
     */
    private function legacyGuestParticipant(Poll $poll, string $displayName, CarbonImmutable $firstSeenAt): Participant
    {
        return Participant::updateOrCreate(
            [
                'poll_id' => $poll->getKey(),
                'guest_token_hash' => hash('sha256', 'demo-legacy-guest:'.$poll->getKey().':'.$displayName),
            ],
            ['display_name' => $displayName, 'first_seen_at' => $firstSeenAt],
        );
    }
}
