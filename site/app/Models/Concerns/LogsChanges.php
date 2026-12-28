<?php

namespace App\Models\Concerns;

use App\Models\ChangeLog;
use App\Models\User;
use BackedEnum;
use Illuminate\Support\Str;

/**
 * Records who changed a model and when, wherever the change came from (app, web admin or terminal). A password is only
 * ever recorded as "changed". Changes nobody on the team made (seeders, a customer's review) are not recorded.
 */
trait LogsChanges
{
    protected static function bootLogsChanges(): void
    {
        static::created(fn (self $model) => $model->logChange('created', array_fill_keys(array_keys($model->getAttributes()), null), $model->getAttributes()));
        static::updated(fn (self $model) => $model->logChange('updated', $model->getPrevious(), $model->getChanges()));
        static::deleted(fn (self $model) => $model->logChange('deleted', [], []));
    }

    /** The name an entry shows for this record. */
    public function changeLabel(): string
    {
        return (string) ($this->name_ar ?? $this->name ?? '#'.$this->getKey());
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function logChange(string $action, array $before, array $after): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User && ! $this instanceof User) {
            return;
        }

        $changes = [];
        foreach ($after as $field => $value) {
            if (in_array($field, ['id', 'created_at', 'updated_at', 'remember_token', 'client_key', 'email_verified_at', 'history'], true)) {
                continue;
            }
            if ($field === 'password') {
                $changes[$field] = [null, 'changed'];
            } elseif ($action === 'updated' || $value !== null) {
                $changes[$field] = [self::loggable($before[$field] ?? null), self::loggable($value)];
            }
        }

        if ($action === 'updated' && $changes === []) {
            return;
        }

        ChangeLog::create([
            'user_id' => $actor instanceof User && $actor->exists ? $actor->id : null,
            'user_name' => $actor instanceof User ? Str::limit($actor->name, 77) : null,
            'action' => $action,
            'subject_type' => Str::snake(class_basename($this)),
            'subject_id' => $this->getKey(),
            'subject_label' => Str::limit($this->changeLabel(), 250),
            'changes' => $changes,
            'source' => match (true) {
                request()->is('api/*') => 'api',
                app()->runningInConsole() && ! $actor => 'terminal',
                default => 'admin',
            },
        ]);
    }

    private static function loggable(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            is_string($value) => Str::limit($value, 500),
            is_scalar($value), $value === null => $value,
            default => json_decode((string) json_encode($value), true),
        };
    }
}
