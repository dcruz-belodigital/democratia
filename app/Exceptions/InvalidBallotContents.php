<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * The submitted ballot did not describe a valid vote for this poll. Raised by
 * the persistence actions as well as by validation, because a form can be
 * replayed against options that have since changed.
 */
class InvalidBallotContents extends DomainRuleException
{
    /**
     * @param  string  $translationKey  a key inside ballots.errors
     * @param  array<string, mixed>  $replacements
     */
    public function __construct(
        private readonly string $translationKey,
        private readonly array $replacements = [],
    ) {
        parent::__construct('Invalid ballot: '.$translationKey);
    }

    public static function incompleteRanking(): self
    {
        return new self('incomplete_ranking');
    }

    public static function duplicateOption(): self
    {
        return new self('duplicate_option');
    }

    public static function duplicateRank(): self
    {
        return new self('duplicate_rank');
    }

    public static function unknownOption(): self
    {
        return new self('unknown_option');
    }

    public static function tooFewSelections(): self
    {
        return new self('too_few_selections');
    }

    public static function tooManySelections(int $limit): self
    {
        return new self('too_many_selections', ['count' => $limit]);
    }

    public function userMessage(): string
    {
        if ($this->translationKey === 'too_many_selections') {
            return trans_choice(
                'ballots.errors.too_many_selections',
                (int) $this->replacements['count'],
                $this->replacements,
            );
        }

        return __('ballots.errors.'.$this->translationKey, $this->replacements);
    }
}
