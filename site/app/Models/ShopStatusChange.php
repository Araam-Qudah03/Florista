<?php

namespace App\Models;

use Database\Factories\ShopStatusChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of the shop status: who set it, from where (app, ops, admin, api or migration), and when.
 */
class ShopStatusChange extends Model
{
    /** @use HasFactory<ShopStatusChangeFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['status', 'extra_minutes', 'ends_at', 'user_id', 'source'];

    protected function casts(): array
    {
        return [
            'extra_minutes' => 'integer',
            'ends_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
