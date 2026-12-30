<?php

namespace App\Application\Admin;

use App\Domain\Admin\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records administrator actions so marketplace changes can be traced
 * back to who did what, and to which record.
 */
final class AdminAuditLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(string $action, ?Model $subject = null, array $meta = [], ?string $subjectLabel = null): AdminAuditLog
    {
        $actor = Auth::user();

        return AdminAuditLog::query()->create([
            'actor_id' => $actor instanceof User ? $actor->getKey() : null,
            'action' => $action,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subjectLabel ?? $this->labelFor($subject),
            'meta' => $meta === [] ? null : $meta,
            'ip_address' => request()->ip(),
        ]);
    }

    private function labelFor(?Model $subject): ?string
    {
        if ($subject === null) {
            return null;
        }

        foreach (['name', 'code', 'title', 'email'] as $attribute) {
            $value = $subject->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        if (method_exists($subject, 'reference')) {
            return $subject->reference();
        }

        return class_basename($subject).' #'.$subject->getKey();
    }
}
