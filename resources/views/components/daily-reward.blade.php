@props(['state'])

{{--
    The daily reward panel.

    Restrained on purpose (§9.5): no wheel, no loot box, no confetti, and no countdown
    implying scarcity. The reward is a fixed, published number and the panel says what
    it is before you press anything — there is nothing to reveal, so there is nothing to
    dress up as a reveal.

    The streak is drawn as a row of small marks rather than a number alone, which is a
    modest visualisation and readable at a glance. It caps at the cycle length, because
    a row of forty-seven dots communicates nothing.
--}}
<x-card>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="flex items-center gap-2 text-base font-semibold tracking-tight">
                <x-icon name="gift" class="size-5 text-accent" />
                {{ __('daily_rewards.heading') }}
            </h2>

            <p class="mt-1 text-sm text-muted">
                @if ($state['claimable'])
                    {{ trans_choice('daily_rewards.available', $state['points'], [
                        'count' => $state['points'],
                        'day' => $state['next_streak_day'],
                    ]) }}
                @else
                    {{ __('daily_rewards.claimed_today') }}
                @endif
            </p>
        </div>

        @if ($state['claimable'])
            <form method="POST" action="{{ route('daily-reward.store') }}">
                @csrf
                <x-button type="submit">{{ __('daily_rewards.claim') }}</x-button>
            </form>
        @else
            <p class="text-xs text-subtle">
                {{ __('daily_rewards.next_claim', [
                    'time' => $state['available_at']->isoFormat('LT'),
                ]) }}
            </p>
        @endif
    </div>

    <div class="mt-5 border-t border-line pt-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="flex items-center gap-1.5 text-sm">
                <x-icon name="flame" class="size-4 text-accent" />
                <span class="font-medium">
                    {{ trans_choice('daily_rewards.streak', $state['streak'], ['count' => $state['streak']]) }}
                </span>
            </p>

            @if ($state['next_milestone'] !== null)
                <p class="text-xs text-subtle">
                    {{ __('daily_rewards.next_milestone', [
                        'day' => $state['next_milestone']['day'],
                        'points' => $state['next_milestone']['points'],
                    ]) }}
                </p>
            @endif
        </div>

        {{--
            The current cycle, as marks. `aria-hidden` because the sentence above states
            the streak exactly — a screen reader should not also count thirty dots.
        --}}
        @if ($state['streak'] > 0)
            <div aria-hidden="true" class="mt-3 flex flex-wrap gap-1">
                @for ($day = 1; $day <= App\DailyRewards\RewardSchedule::CYCLE_LENGTH; $day++)
                    <span
                        @class([
                            'size-1.5 rounded-full',
                            'bg-accent' => $day <= $state['cycle_day'],
                            'bg-sunken' => $day > $state['cycle_day'],
                        ])
                    ></span>
                @endfor
            </div>
        @endif

        <p class="mt-3 text-xs text-subtle">{{ __('daily_rewards.cycle_note') }}</p>
    </div>
</x-card>
