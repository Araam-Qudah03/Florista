<?php

namespace App\Models;

use Database\Factories\AdminLoginLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A single-use, short-lived link that signs the owner into the web admin from the dashboard app.
 * Only the hash of the secret is stored; the secret itself is shown once, in the link.
 */
#[Fillable(['user_id', 'token_hash', 'expires_at', 'used_at'])]
class AdminLoginLink extends Model
{
    /** @use HasFactory<AdminLoginLinkFactory> */
    use HasFactory;

    /** Seconds a link stays valid. */
    public const LIFETIME_SECONDS = 60;

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime'];
    }

    /**
     * @return array{secret: string, link: self}
     */
    public static function issueFor(User $user): array
    {
        static::query()->where('user_id', $user->id)->whereNull('used_at')->delete();
        static::query()->where('expires_at', '<', now())->delete();

        $secret = Str::random(64);

        $link = static::query()->create([
            'user_id' => $user->id,
            'token_hash' => static::hashOf($secret),
            'expires_at' => now()->addSeconds(self::LIFETIME_SECONDS),
        ]);

        return ['secret' => $secret, 'link' => $link];
    }

    public static function hashOf(string $secret): string
    {
        return hash('sha256', $secret);
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }

    public function expiresAt(): Carbon
    {
        return $this->expires_at;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
