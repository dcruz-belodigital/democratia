@php
    $user = auth()->user();

    /*
     * Read once and removed, so the prompt appears on the page the reader lands on
     * after signing in and not again on the next click.
     */
    $pending = $user !== null
        && session()->pull(App\Listeners\PromptDailyRewardOnSignIn::SESSION_KEY, false);

    $state = $pending ? app(App\DailyRewards\DailyRewardState::class)->summarise($user) : null;

    // Re-checked here as well as in the listener: the reward may have been claimed in
    // another tab between signing in and this page rendering.
    $show = $state !== null && $state['claimable'];
@endphp

@if ($show)
    {{--
        The daily reward, offered once after signing in.

        **It offers; it does not award.** The only way to claim is the button below,
        which posts. Signing in never pays anybody — see PromptDailyRewardOnSignIn.

        A native `<dialog>`, so focus trapping, Escape and the backdrop come from the
        platform rather than from hand-written key handlers. It is opened from `x-init`
        rather than on load in CSS, which means without JavaScript nothing is shown and
        nothing is broken: the same claim panel is on the dashboard either way.

        Deliberately plain. It states the day, the exact amount, and what the next
        higher day pays — all fixed, knowable numbers. No wheel, no reels, no confetti,
        no countdown implying the offer expires: it is available all day, and tomorrow
        there will be another.
    --}}
    <div x-data="dailyRewardPrompt" x-init="open()">
        <dialog
            x-ref="dialog"
            aria-labelledby="daily-reward-prompt-title"
            class="w-[min(24rem,calc(100vw-2rem))] rounded-2xl border border-line bg-overlay p-6 text-ink shadow-overlay backdrop:bg-black/50"
        >
            <div class="flex items-start gap-3">
                <span
                    aria-hidden="true"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent-soft-ink"
                >
                    <x-icon name="gift" class="size-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <h2 id="daily-reward-prompt-title" class="text-base font-semibold">
                        {{ __('daily_rewards.prompt.title') }}
                    </h2>

                    <p class="mt-1 text-sm text-muted">
                        {{ trans_choice('daily_rewards.available', $state['points'], [
                            'count' => $state['points'],
                            'day' => $state['next_streak_day'],
                        ]) }}
                    </p>

                    @if ($state['next_milestone'])
                        <p class="mt-1 text-xs text-subtle">
                            {{ __('daily_rewards.next_milestone', $state['next_milestone']) }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('daily-reward.store') }}" class="contents">
                    @csrf
                    <x-button type="submit">
                        <x-icon name="gift" class="size-4" />
                        {{ __('daily_rewards.claim') }}
                    </x-button>
                </form>

                <x-button type="button" variant="ghost" size="sm" x-on:click="close()">
                    {{ __('daily_rewards.prompt.later') }}
                </x-button>

                <a
                    href="{{ route('rewards.index') }}"
                    class="ms-auto text-xs font-medium text-muted underline underline-offset-4 hover:text-ink"
                >
                    {{ __('daily_rewards.prompt.see_all') }}
                </a>
            </div>
        </dialog>
    </div>
@endif
