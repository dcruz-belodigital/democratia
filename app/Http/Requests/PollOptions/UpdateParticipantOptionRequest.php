<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Models\Poll;
use App\Models\PollOption;
use App\Support\ParticipantContext;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class UpdateParticipantOptionRequest extends PollOptionRequest
{
    public function authorize(ParticipantContext $participants): Response
    {
        $participant = $participants->current($this->user(), $this->poll());

        return Gate::inspect('modify', [$this->option(), $participant]);
    }

    protected function poll(): Poll
    {
        return $this->route('poll');
    }

    protected function ignoredOptionId(): ?int
    {
        return (int) $this->option()->getKey();
    }

    private function option(): PollOption
    {
        return $this->route('option');
    }
}
