<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = ['first_name', 'last_name', 'phone', 'email', 'message', 'locale', 'read_at', 'reply', 'replied_at', 'replied_by'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function changeLabel(): string
    {
        return $this->fullName();
    }

    /** @return BelongsTo<User, $this> */
    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /** Reading is not a change worth an entry in the change log. */
    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->saveQuietly();
        }
    }
}
