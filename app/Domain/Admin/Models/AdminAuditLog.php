<?php

namespace App\Domain\Admin\Models;

use App\Models\User;
use App\Support\Models\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed>|null $meta
 */
#[Fillable([
    'actor_id',
    'action',
    'subject_type',
    'subject_id',
    'subject_label',
    'meta',
    'ip_address',
])]
class AdminAuditLog extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return str($this->action)->replace('.', ' ')->headline()->toString();
    }
}
