<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Concerns\LogsChanges;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\HasApiTokens;

/**
 * Shop team accounts. Customers are not users: they sign in by phone (see Customer).
 * The owner is the admin and may do everything; staff may do what their permissions allow; a disabled account nothing.
 */
#[Fillable(['name', 'email', 'password', 'role', 'permissions', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, LogsChanges, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'permissions' => 'array',
            'seen' => 'array',
            'disabled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->permissions !== null) {
                $user->permissions = Permission::normalise($user->permissions);
            }

            if ($user->disabled_at !== null && $user->isDirty('disabled_at')) {
                $user->remember_token = Str::random(60);
            }
        });

        static::updating(function (User $user): void {
            $wasActiveOwner = $user->getRawOriginal('role') === UserRole::Owner->value && $user->getRawOriginal('disabled_at') === null;

            if ($wasActiveOwner && ! $user->isOwner()) {
                $user->refuseIfLastOwner();
            }
        });

        // A disabled account, or one whose password was reset, signs out everywhere and gets no more pushes
        static::updated(function (User $user): void {
            if (! $user->isStaff() || $user->wasChanged('password')) {
                $user->signOutEverywhere();
            }
        });

        // A removed account signs out of the app on every device
        static::deleting(function (User $user): void {
            if ($user->isOwner()) {
                $user->refuseIfLastOwner();
            }

            $user->signOutEverywhere();
        });
    }

    /** An active team account. */
    public function isStaff(): bool
    {
        return $this->role !== null && $this->disabled_at === null;
    }

    /** The admin: an active owner. */
    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner && $this->isStaff();
    }

    /** The one check behind every screen and request. */
    public function allows(Permission $permission): bool
    {
        return $this->isOwner() || ($this->isStaff() && in_array($permission->value, $this->allowed(), true));
    }

    /**
     * @return list<string>
     */
    public function allowed(): array
    {
        return $this->isOwner() ? array_column(Permission::cases(), 'value') : ($this->isStaff() ? Permission::normalise($this->permissions ?? []) : []);
    }

    /**
     * Active owners. The shop always keeps at least one.
     *
     * @return Builder<User>
     */
    public static function activeOwners(): Builder
    {
        return self::query()->where('role', UserRole::Owner)->whereNull('disabled_at');
    }

    public function isLastOwner(): bool
    {
        return $this->isOwner() && self::activeOwners()->whereKeyNot($this->getKey())->doesntExist();
    }

    public function signOutEverywhere(): void
    {
        $this->tokens()->delete();
        $this->deviceTokens()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->getKey())->delete();
        }
    }

    /** Locks the owners' rows, so two admins cannot remove each other at the same moment. */
    private function refuseIfLastOwner(): void
    {
        if (self::activeOwners()->lockForUpdate()->pluck('id')->reject(fn (int $id): bool => $id === $this->getKey())->isEmpty()) {
            throw ValidationException::withMessages(['role' => __('admin.user.last_owner')]);
        }
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
