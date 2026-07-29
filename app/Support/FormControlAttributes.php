<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\ViewErrorBag;

/**
 * The attributes a form control needs in order to be submittable and accessible.
 *
 * The `x-form.field` component owns the label, help text and error message, while
 * the control itself is passed in as a slot. A slot cannot be handed attributes
 * after the fact — `ComponentSlot::withAttributes()` decorates the slot object,
 * not the component rendered inside it — so each control reads the field's `name`
 * and `help` with `@aware` and builds its own attributes from them here.
 *
 * Keeping that in one place means the wiring between a label's `for`, a control's
 * `id`, and the ids referenced by `aria-describedby` cannot drift apart.
 */
final class FormControlAttributes
{
    /**
     * @return array<string, string> empty when the control has no owning field
     */
    public function for(?string $name, ?string $help, ViewErrorBag $errors): array
    {
        if ($name === null || $name === '') {
            return [];
        }

        $id = $this->id($name);
        $hasError = $errors->has($this->errorKey($name));

        $describedBy = array_filter([
            $help === null || $help === '' ? null : $id.'-help',
            $hasError ? $id.'-error' : null,
        ]);

        return array_filter([
            'name' => $name,
            'id' => $id,
            'aria-describedby' => $describedBy === [] ? null : implode(' ', $describedBy),
            'aria-invalid' => $hasError ? 'true' : null,
        ], fn (?string $value): bool => $value !== null);
    }

    /**
     * A name such as `rankings[7]` is not a usable HTML id, so brackets are folded
     * the same way the validator folds them.
     */
    public function id(string $name): string
    {
        return trim(str_replace(['[', ']'], ['-', ''], $name), '-');
    }

    public function errorKey(string $name): string
    {
        return str_replace(['[', ']'], ['.', ''], $name);
    }
}
