<?php

namespace App\Support\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Adds a public ULID route key to models that opt into this trait.
 *
 * Models using this trait must define a unique ULID column named public_id.
 * Keep internal database primary keys as BIGINT.
 */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(static function (Model $model): void {
            if (blank($model->getAttribute('public_id'))) {
                $model->setAttribute('public_id', (string) Str::ulid());
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
