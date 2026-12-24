<?php

namespace App\Domain\Sellers\Models;

use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }
}
