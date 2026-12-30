<?php

namespace App\Domain\Sellers\Models;

use App\Models\User;
use App\Support\Models\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pending invitation for someone who does not have an account yet.
 * It is applied when they register with the invited email address.
 */
#[Fillable([
    'vendor_id',
    'email',
    'role',
    'token_hash',
    'invited_by_user_id',
    'expires_at',
    'accepted_at',
])]
class VendorTeamInvitation extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    /**
     * @param  Builder<VendorTeamInvitation>  $query
     * @return Builder<VendorTeamInvitation>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now());
    }
}
