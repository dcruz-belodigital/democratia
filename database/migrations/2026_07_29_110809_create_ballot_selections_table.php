<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ballot_selections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ballot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['ballot_id', 'poll_option_id']);
            $table->index('poll_option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ballot_selections');
    }
};
