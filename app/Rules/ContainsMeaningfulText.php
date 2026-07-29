<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Lang;

/**
 * Rejects input that is empty once whitespace, punctuation and symbols are
 * removed, so "   " and "---" cannot become an option subject.
 */
class ContainsMeaningfulText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (preg_match('/[\p{L}\p{N}]/u', $value) === 1) {
            return;
        }

        $key = 'validation.custom.'.$attribute.'.not_only_punctuation';

        $fail(Lang::has($key) ? __($key) : __('options.errors.blank_after_trim'));
    }
}
