<?php

declare(strict_types=1);

namespace App\Achievements;

use App\Enums\AchievementCategory;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Every achievement Democratia defines, and the shape of the graph between them.
 *
 * The registry validates itself the first time it is asked for anything, and throws
 * on two mistakes that would otherwise be silent:
 *
 *  - a prerequisite naming an achievement that does not exist, which would make a
 *    dependent achievement permanently unreachable;
 *  - a cycle, which would make every achievement in it permanently unreachable.
 *
 * Both are developer errors, so they fail loudly at the first call rather than being
 * skipped or logged. An architecture test asserts the shipped graph is valid, so the
 * suite catches either before anybody runs the application.
 */
final class AchievementRegistry
{
    /** @var array<string, AchievementDefinition>|null */
    private ?array $resolved = null;

    /**
     * The shipped catalogue is the default, and is what the container resolves. An
     * explicit set can be passed instead, which is how the validation itself is tested:
     * a cycle must be provable without adding one to the real catalogue.
     *
     * @param  array<int, AchievementDefinition>|null  $definitions
     */
    public function __construct(private readonly ?array $catalogue = null) {}

    /**
     * @return Collection<string, AchievementDefinition>
     */
    public function all(): Collection
    {
        return new Collection($this->definitions());
    }

    /**
     * Achievements that may still be unlocked. Inactive ones stay readable through
     * `find()` so a person's history keeps rendering.
     *
     * @return Collection<string, AchievementDefinition>
     */
    public function active(): Collection
    {
        return $this->all()->filter(fn (AchievementDefinition $definition): bool => $definition->isActive);
    }

    public function find(string $key): ?AchievementDefinition
    {
        return $this->definitions()[$key] ?? null;
    }

    /**
     * @throws RuntimeException when the key is not defined
     */
    public function get(string $key): AchievementDefinition
    {
        return $this->find($key) ?? throw new RuntimeException("Unknown achievement [{$key}].");
    }

    public function has(string $key): bool
    {
        return $this->find($key) !== null;
    }

    /**
     * Active achievements grouped by category, in presentation order.
     *
     * @return Collection<string, Collection<int, AchievementDefinition>>
     */
    public function byCategory(): Collection
    {
        $grouped = $this->active()
            ->sortBy(fn (AchievementDefinition $definition): int => $definition->sortOrder)
            ->groupBy(fn (AchievementDefinition $definition): string => $definition->category->value);

        // Reordered to the enum's sequence so the page does not depend on the order
        // definitions happen to be declared in.
        return new Collection(array_filter(array_map(
            fn (AchievementCategory $category) => $grouped->get($category->value),
            array_combine(
                array_map(fn (AchievementCategory $c): string => $c->value, AchievementCategory::ordered()),
                AchievementCategory::ordered(),
            ),
        )));
    }

    /**
     * The achievements that name the given key as a prerequisite — the edges out of a
     * node, used to draw the tree.
     *
     * @return Collection<int, AchievementDefinition>
     */
    public function dependents(string $key): Collection
    {
        return $this->active()
            ->filter(fn (AchievementDefinition $definition): bool => in_array($key, $definition->prerequisites, true))
            ->sortBy(fn (AchievementDefinition $definition): int => $definition->sortOrder)
            ->values();
    }

    /**
     * Active achievements with no prerequisites: where each path starts.
     *
     * @return Collection<int, AchievementDefinition>
     */
    public function roots(): Collection
    {
        return $this->active()
            ->reject(fn (AchievementDefinition $definition): bool => $definition->hasPrerequisites())
            ->sortBy(fn (AchievementDefinition $definition): int => $definition->sortOrder)
            ->values();
    }

    /**
     * @return array<string, AchievementDefinition>
     */
    private function definitions(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $definitions = [];

        foreach ($this->catalogue ?? AchievementCatalogue::definitions() as $definition) {
            $definitions[$definition->key] = $definition;
        }

        $this->guard($definitions);

        return $this->resolved = $definitions;
    }

    /**
     * @param  array<string, AchievementDefinition>  $definitions
     */
    private function guard(array $definitions): void
    {
        foreach ($definitions as $definition) {
            foreach ($definition->prerequisites as $prerequisite) {
                if (! array_key_exists($prerequisite, $definitions)) {
                    throw new RuntimeException(
                        "Achievement [{$definition->key}] requires unknown achievement [{$prerequisite}]."
                    );
                }
            }
        }

        $this->assertAcyclic($definitions);
    }

    /**
     * Depth-first search with a three-colour marking, which is the standard way to
     * find a cycle in a directed graph: a node reached while it is still being
     * explored closes a loop.
     *
     * @param  array<string, AchievementDefinition>  $definitions
     */
    private function assertAcyclic(array $definitions): void
    {
        /** @var array<string, int> $state 0 unvisited, 1 in progress, 2 done */
        $state = [];

        $visit = function (string $key, array $path) use (&$visit, &$state, $definitions): void {
            if (($state[$key] ?? 0) === 2) {
                return;
            }

            if (($state[$key] ?? 0) === 1) {
                $cycle = implode(' → ', [...$path, $key]);

                throw new RuntimeException("Achievement prerequisites form a cycle: {$cycle}.");
            }

            $state[$key] = 1;

            foreach ($definitions[$key]->prerequisites as $prerequisite) {
                $visit($prerequisite, [...$path, $key]);
            }

            $state[$key] = 2;
        };

        foreach (array_keys($definitions) as $key) {
            $visit($key, []);
        }
    }
}
