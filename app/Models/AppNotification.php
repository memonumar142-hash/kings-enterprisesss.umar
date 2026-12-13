<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = ['user_id', 'audience', 'type', 'title', 'message', 'link', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeForAdmins(Builder $query): Builder
    {
        return $query->where('audience', 'admin')->whereNull('user_id');
    }

    public function scopeForCustomer(Builder $query, int $userId): Builder
    {
        return $query->where('audience', 'customer')->where('user_id', $userId);
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    public static function unreadCountForAdmins(): int
    {
        return static::query()->forAdmins()->unread()->count();
    }

    public static function unreadCountForCustomer(int $userId): int
    {
        return static::query()->forCustomer($userId)->unread()->count();
    }
}
