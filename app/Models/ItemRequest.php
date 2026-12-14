<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ItemRequest extends Model
{
    public const CANCELLATION_REASONS = [
        'requester_no_show' => 'Requester no-show',
        'owner_unavailable' => 'Owner unavailable',
        'no_longer_needed' => 'Item no longer needed',
        'scheduling_conflict' => 'Scheduling conflict',
        'damaged_or_unavailable' => 'Item damaged or unavailable',
        'other' => 'Other',
    ];

    protected $fillable = ['requester_id', 'message'];

    protected $hidden = ['message', 'pickup_pin', 'pin_fingerprint', 'cancellation_reason'];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'pickup_pin' => 'encrypted',
            'reminded_at' => 'datetime',
            'pin_failed_attempts' => 'integer',
            'pin_locked_until' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [RequestStatus::Pending, RequestStatus::Accepted]);
    }

    public function withLockedExchange(callable $apply): mixed
    {
        return DB::transaction(function () use ($apply) {
            // Take the item lock before the request lock across every exchange action.
            $item = Item::visible()->lockForUpdate()->findOrFail($this->item_id);
            $exchange = $item->requests()->lockForUpdate()->findOrFail($this->id);
            $exchange->setRelation('item', $item);

            return $apply($exchange);
        });
    }

    public function issuePin(): void
    {
        // Retain only keyed fingerprints after cancellation to prevent reuse on this item.
        do {
            $pin = sprintf('%04d', random_int(0, 9999));
            $fingerprint = hash_hmac('sha256', $this->item_id.':'.$pin, config('app.key'));
        } while ($this->item->requests()->where('pin_fingerprint', $fingerprint)->exists());

        $this->pickup_pin = $pin;
        $this->pin_fingerprint = $fingerprint;
    }

    public function reminderOnCooldown(): bool
    {
        return $this->reminded_at?->isAfter(now()->subHours(24)) ?? false;
    }
}
