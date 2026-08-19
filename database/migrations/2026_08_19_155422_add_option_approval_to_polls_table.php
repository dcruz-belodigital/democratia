<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether options suggested by participants wait for the owner's approval.
 *
 * Defaults to false, so nothing changes for a poll that already exists or for an
 * owner who does not ask for it. It is meaningful only alongside
 * `option_mode = open_to_participants`; PollConfiguration forces it off otherwise,
 * so a poll only its owner adds options to can never be left carrying it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->boolean('require_option_approval')->default(false)->after('option_mode');
        });
    }

    public function down(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->dropColumn('require_option_approval');
        });
    }
};
