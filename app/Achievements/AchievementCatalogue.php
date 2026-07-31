<?php

declare(strict_types=1);

namespace App\Achievements;

use App\Enums\AchievementCategory;

/**
 * The achievements Democratia ships with.
 *
 * One flat list, read once by the registry. Kept separate from the registry so that
 * class is about graph behaviour and this one is about content — adding an
 * achievement means editing only this file plus two translation files.
 *
 * `sortOrder` is spaced in tens so an achievement can be inserted into a path later
 * without renumbering the ones around it.
 *
 * A note on the point values, which come from the brief. They rise steeply along each
 * path — 5, 10, 25, 50 for voting — because the milestones get much harder, and the
 * top of a path should be worth reaching. They stay well below what organising real
 * polls earns over the same period, so achievements reward *having participated*
 * rather than becoming the reason to.
 */
final class AchievementCatalogue
{
    /**
     * @return array<int, AchievementDefinition>
     */
    public static function definitions(): array
    {
        return [
            // Getting started ------------------------------------------------
            new AchievementDefinition(
                key: 'welcome',
                category: AchievementCategory::GettingStarted,
                icon: 'lock-open',
                points: 5,
                sortOrder: 10,
            ),
            new AchievementDefinition(
                key: 'first_choice',
                category: AchievementCategory::GettingStarted,
                icon: 'vote',
                points: 5,
                sortOrder: 20,
            ),

            // Voting ---------------------------------------------------------
            new AchievementDefinition(
                key: 'regular_voter',
                category: AchievementCategory::Voting,
                icon: 'vote',
                points: 10,
                target: 10,
                prerequisites: ['first_choice'],
                sortOrder: 30,
            ),
            new AchievementDefinition(
                key: 'dedicated_voter',
                category: AchievementCategory::Voting,
                icon: 'vote',
                points: 25,
                target: 50,
                prerequisites: ['regular_voter'],
                sortOrder: 40,
            ),
            new AchievementDefinition(
                key: 'voice_of_the_community',
                category: AchievementCategory::Voting,
                icon: 'trophy',
                points: 50,
                target: 100,
                prerequisites: ['dedicated_voter'],
                sortOrder: 50,
            ),

            // Poll creation --------------------------------------------------
            new AchievementDefinition(
                key: 'first_poll',
                category: AchievementCategory::PollCreation,
                icon: 'plus',
                points: 10,
                sortOrder: 60,
            ),
            new AchievementDefinition(
                key: 'poll_organizer',
                category: AchievementCategory::PollCreation,
                icon: 'plus',
                points: 20,
                target: 5,
                prerequisites: ['first_poll'],
                sortOrder: 70,
            ),
            new AchievementDefinition(
                key: 'community_organizer',
                category: AchievementCategory::PollCreation,
                icon: 'trophy',
                points: 50,
                target: 25,
                prerequisites: ['poll_organizer'],
                sortOrder: 80,
            ),

            // Ideas and options ----------------------------------------------
            new AchievementDefinition(
                key: 'first_idea',
                category: AchievementCategory::Ideas,
                icon: 'book',
                points: 5,
                sortOrder: 90,
            ),
            new AchievementDefinition(
                key: 'popular_idea',
                category: AchievementCategory::Ideas,
                icon: 'book',
                points: 15,
                prerequisites: ['first_idea'],
                sortOrder: 100,
            ),
            new AchievementDefinition(
                key: 'idea_maker',
                category: AchievementCategory::Ideas,
                icon: 'trophy',
                points: 40,
                target: 5,
                prerequisites: ['popular_idea'],
                sortOrder: 110,
            ),

            // Community ------------------------------------------------------
            new AchievementDefinition(
                key: 'early_supporter',
                category: AchievementCategory::Community,
                icon: 'clock',
                points: 10,
                target: 5,
                sortOrder: 120,
            ),
            new AchievementDefinition(
                key: 'active_citizen',
                category: AchievementCategory::Community,
                icon: 'user',
                points: 20,
                target: 4,
                sortOrder: 130,
            ),

            // Daily rewards --------------------------------------------------
            new AchievementDefinition(
                key: 'first_claim',
                category: AchievementCategory::DailyRewards,
                icon: 'gift',
                points: 2,
                sortOrder: 140,
            ),
            new AchievementDefinition(
                key: 'five_day_streak',
                category: AchievementCategory::DailyRewards,
                icon: 'flame',
                points: 5,
                target: 5,
                prerequisites: ['first_claim'],
                sortOrder: 150,
            ),
            new AchievementDefinition(
                key: 'consistent_citizen',
                category: AchievementCategory::DailyRewards,
                icon: 'flame',
                points: 30,
                target: 30,
                prerequisites: ['five_day_streak'],
                sortOrder: 160,
            ),

            /*
             * Special --------------------------------------------------------
             *
             * The one hidden achievement, and deliberately the only one: hiding a
             * milestone somebody is working towards would make the page useless as a
             * guide. This is a small surprise for a thing nobody sets out to do —
             * suggesting the winning option in a poll they were also invited to late.
             */
            new AchievementDefinition(
                key: 'kingmaker',
                category: AchievementCategory::Special,
                icon: 'trophy',
                points: 15,
                prerequisites: ['popular_idea'],
                isHidden: true,
                sortOrder: 170,
            ),
        ];
    }
}
