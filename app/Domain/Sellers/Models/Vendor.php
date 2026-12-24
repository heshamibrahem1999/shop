<?php

namespace App\Domain\Sellers\Models;

use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Models\User;
use App\Support\Models\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'legal_name',
    'email',
    'phone',
    'status',
    'default_currency',
    'settings',
    'created_by_user_id',
])]
class Vendor extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'status' => VendorStatus::class,
            'settings' => 'array',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(VendorMembership::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'vendor_memberships')
            ->as('membership')
            ->withPivot(['id', 'status', 'invited_by_user_id', 'joined_at'])
            ->withTimestamps();
    }

    public function activeMembers(): BelongsToMany
    {
        return $this->members()
            ->wherePivot('status', VendorMembershipStatus::Active->value);
    }
}
