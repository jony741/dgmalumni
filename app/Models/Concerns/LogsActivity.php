<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Models\Registration;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Writes an ActivityLog entry whenever the model is added, changed, deleted or restored,
 * with the old and new value of every changed field. Secrets are never stored.
 */
trait LogsActivity
{
    /** Never logged: bookkeeping columns that change on their own. */
    protected static array $activityIgnored = ['id', 'public_id', 'created_at', 'updated_at', 'deleted_at', 'last_login_at', 'remember_token', 'locale'];

    /** Logged as "changed" without any value. */
    protected static array $activitySecret = ['password', 'password_encrypted'];

    public const HIDDEN_VALUE = '(hidden)';

    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => $model->writeActivity('created'));
        static::updated(fn ($model) => $model->writeActivity('updated'));
        static::deleted(fn ($model) => $model->writeActivity(
            in_array(SoftDeletes::class, class_uses_recursive($model)) && ! $model->isForceDeleting() ? 'deleted' : 'force_deleted'
        ));

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class))) {
            static::restored(fn ($model) => $model->writeActivity('restored'));
        }
    }

    /**
     * Override to skip some events (e.g. noisy gateway steps).
     */
    public function shouldLogActivity(string $event): bool
    {
        return true;
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')->where('subject_type', $this->getMorphClass());
    }

    protected function writeActivity(string $event): void
    {
        if (! $this->shouldLogActivity($event)) {
            return;
        }

        $changes = match ($event) {
            'created' => $this->activityDiff(array_keys($this->getAttributes()), fresh: true),
            'updated' => $this->activityDiff(array_keys($this->getChanges())),
            default => null,
        };

        if ($event === 'updated' && ! $changes) {
            return; // nothing meaningful changed (e.g. only a timestamp)
        }

        ActivityLog::record($this, $event, $this->activityDescription($event, $changes ?? []), $changes);
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function activityDiff(array $fields, bool $fresh = false): array
    {
        $diff = [];

        foreach (array_diff($fields, static::$activityIgnored) as $field) {
            $old = $fresh ? null : $this->getRawOriginal($field);
            $new = $this->getAttributes()[$field] ?? null;

            if ($fresh && ($new === null || $new === '')) {
                continue;
            }

            if (in_array($field, static::$activitySecret, true)) {
                $diff[$field] = ['old' => $fresh ? null : self::HIDDEN_VALUE, 'new' => $new === null ? null : self::HIDDEN_VALUE];

                continue;
            }

            $old = self::activityValue($old);
            $new = self::activityValue($new);

            if (! $fresh && $old === $new) {
                continue;
            }

            $diff[$field] = ['old' => $old, 'new' => $new];
        }

        return $diff;
    }

    private static function activityValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_string($value) && mb_strlen($value) > 2000 => mb_substr($value, 0, 2000).'…',
            default => $value,
        };
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    protected function activityDescription(string $event, array $changes): string
    {
        $kind = strtolower(class_basename($this));
        [$causer] = ActivityLog::currentCauser();
        $bySelf = $this instanceof Registration && $causer instanceof Registration && $causer->is($this);
        $fields = array_keys($changes);

        if ($event === 'updated' && $fields && ! array_diff($fields, static::$activitySecret)) {
            return $bySelf ? 'Student changed own password' : ucfirst($kind).' password changed';
        }

        if ($event === 'updated' && $fields === ['photo_path']) {
            return $bySelf ? 'Student changed own photo' : 'Photo changed';
        }

        if ($bySelf && $event === 'updated') {
            return 'Student updated own profile';
        }

        return ucfirst($kind).' '.match ($event) {
            'created' => 'added',
            'updated' => 'updated',
            'deleted' => 'deleted',
            'force_deleted' => 'permanently deleted',
            'restored' => 'restored',
            default => $event,
        };
    }
}
