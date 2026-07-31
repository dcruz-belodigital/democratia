<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\MarkdownCollection;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

/**
 * When Democratia was last released.
 *
 * Democratia has **no product version**, deliberately. A version number is a
 * promise about compatibility that a single deployed application does not need to
 * make, and inventing one invites the next question — is this a minor or a major?
 * — which nobody here can answer usefully. A release date says the one thing a
 * reader actually wants: how recent is what I am looking at.
 *
 * The date is resolved from `APP_RELEASED_AT` when the deployment sets it, and
 * otherwise from the newest changelog entry, so a local checkout is never blank
 * and production can be exact. Resolved in one place because §2.3 of the brief is
 * explicit that it must not be hardcoded across templates — the footer asks this
 * class, and nothing else knows how the answer is found.
 */
final class ReleaseInformation
{
    public function __construct(private readonly MarkdownLibrary $library) {}

    /**
     * The most recent release date, or null when there is nothing to report.
     */
    public function releasedOn(): ?CarbonImmutable
    {
        return $this->fromConfiguration() ?? $this->fromChangelog();
    }

    /**
     * The date formatted in the reader's language — "July 30, 2026" or
     * "30 de julho de 2026".
     */
    public function formatted(): ?string
    {
        return $this->releasedOn()?->isoFormat('LL');
    }

    private function fromConfiguration(): ?CarbonImmutable
    {
        $configured = config('democratia.released_at');

        if (! is_string($configured) || trim($configured) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($configured)->startOfDay();
        } catch (InvalidFormatException) {
            // A malformed environment value must not break every page footer.
            return null;
        }
    }

    private function fromChangelog(): ?CarbonImmutable
    {
        // The changelog reads newest first, so its first entry is the latest.
        return $this->library->first(MarkdownCollection::Changelog)?->releasedOn;
    }
}
