<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

/**
 * Writes an audit log entry whenever a signed-in user creates, changes or
 * deletes the model. Seeders and console tasks have no user and are skipped.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            if (auth()->check()) {
                app(AuditLogger::class)->log('created', $model, null, $model->auditValues($model->getAttributes()));
            }
        });

        static::updated(function ($model) {
            $new = $model->auditValues($model->getChanges());

            if (auth()->check() && $new !== []) {
                $old = array_intersect_key($model->getPrevious(), $new);
                app(AuditLogger::class)->log('updated', $model, $old, $new);
            }
        });

        static::deleted(function ($model) {
            if (auth()->check()) {
                app(AuditLogger::class)->log('deleted', $model, $model->auditValues($model->getAttributes()), null);
            }
        });
    }

    public function auditValues(array $values): array
    {
        return array_diff_key($values, array_flip(['password', 'remember_token', 'created_at', 'updated_at', 'locale']));
    }
}
