<?php

namespace App\Domain\Sellers\Models;

use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property VendorMembershipStatus $status
 * @property Carbon|null $joined_at
 */
#[Fillable([
    'vendor_id',
    'user_id',
    'status',
    'invited_by_user_id',
    'joined_at',
])]
class VendorMembership extends Model
{
    protected function casts(): array
    {
        return [
            'status' => VendorMembershipStatus::class,
            'joined_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }
}
