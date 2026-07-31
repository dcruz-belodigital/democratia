<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Separates "who may view this poll" from "where this poll is advertised".
 *
 * Before this migration a public poll was reachable only through its link, so no
 * poll was listed anywhere. The column therefore defaults to false and existing
 * rows keep exactly the exposure they already had: a poll joins the public
 * directory only when its owner opts in. See docs/architecture.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->boolean('is_discoverable')->default(false)->after('visibility');

            // Backs the public directory query: listed, public, past draft.
            $table->index(['is_discoverable', 'visibility', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->dropIndex(['is_discoverable', 'visibility', 'status']);
            $table->dropColumn('is_discoverable');
        });
    }
};
