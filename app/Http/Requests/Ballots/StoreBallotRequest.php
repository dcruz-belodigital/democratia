<?php

declare(strict_types=1);

namespace App\Http\Requests\Ballots;

use App\Data\ApprovalBallotInput;
use App\Data\RankingBallotInput;
use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates a ballot against the poll's own options so the participant gets
 * field-level feedback. The persistence actions repeat every check, because a
 * form can be replayed after the options or the phase have moved on.
 */
class StoreBallotRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('submitBallot', $this->poll());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $poll = $this->poll();
        $optionCount = $poll->approvedOptions()->count();

        if ($poll->voting_method->isRanking()) {
            return [
                'rankings' => ['required', 'array', 'size:'.$optionCount],
                'rankings.*' => ['required', 'integer', 'min:1', 'max:'.max($optionCount, 1)],
            ];
        }

        return [
            'selections' => ['required', 'array', 'min:1', 'max:'.($poll->approval_selection_limit ?? 1)],
            'selections.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $poll = $this->poll();
                $eligible = array_map('intval', $poll->approvedOptions()->pluck('id')->all());

                $poll->voting_method->isRanking()
                    ? $this->validateRanking($validator, $eligible)
                    : $this->validateSelections($validator, $eligible, $poll);
            },
        ];
    }

    public function toRankingInput(): RankingBallotInput
    {
        return RankingBallotInput::fromValidated($this->validated());
    }

    public function toApprovalInput(): ApprovalBallotInput
    {
        return ApprovalBallotInput::fromValidated($this->validated());
    }

    /**
     * @param  array<int, int>  $eligible
     */
    private function validateRanking(Validator $validator, array $eligible): void
    {
        $submitted = array_map('intval', array_keys((array) $this->input('rankings', [])));
        $ranks = array_map('intval', array_values((array) $this->input('rankings', [])));

        if (array_diff($submitted, $eligible) !== [] || array_diff($eligible, $submitted) !== []) {
            $validator->errors()->add('rankings', __('ballots.errors.incomplete_ranking'));

            return;
        }

        if (count($ranks) !== count(array_unique($ranks))) {
            $validator->errors()->add('rankings', __('ballots.errors.duplicate_rank'));

            return;
        }

        sort($ranks);

        if ($ranks !== range(1, count($eligible))) {
            $validator->errors()->add('rankings', __('ballots.errors.incomplete_ranking'));
        }
    }

    /**
     * @param  array<int, int>  $eligible
     */
    private function validateSelections(Validator $validator, array $eligible, Poll $poll): void
    {
        $submitted = array_map('intval', (array) $this->input('selections', []));

        if (array_diff($submitted, $eligible) !== []) {
            $validator->errors()->add('selections', __('ballots.errors.unknown_option'));

            return;
        }

        $limit = $poll->approval_selection_limit ?? 1;

        if (count($submitted) > $limit) {
            $validator->errors()->add(
                'selections',
                trans_choice('ballots.errors.too_many_selections', $limit, ['count' => $limit]),
            );
        }
    }

    private function poll(): Poll
    {
        return $this->route('poll');
    }
}
