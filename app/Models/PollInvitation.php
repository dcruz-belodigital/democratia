<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PollInvitationStatus;
use Database\Factories\PollInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollInvitation extends Model
{
    /** @use HasFactory<PollInvitationFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PollInvitationStatus::class,
            'invited_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Poll, $this> */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantsAccess(): bool
    {
        return $this->status->grantsAccess();
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereNot('status', PollInvitationStatus::Revoked->value);
    }
}
