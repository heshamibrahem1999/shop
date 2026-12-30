<?php

namespace App\Domain\Identity\Models;

use App\Models\User;
use App\Support\Models\HasPublicId;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'label',
    'recipient_name',
    'phone',
    'country_code',
    'state',
    'city',
    'postal_code',
    'address_line_1',
    'address_line_2',
    'is_default_shipping',
    'is_default_billing',
])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory, HasPublicId;

    protected static function newFactory(): AddressFactory
    {
        return AddressFactory::new();
    }

    protected function casts(): array
    {
        return [
            'is_default_shipping' => 'boolean',
            'is_default_billing' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
