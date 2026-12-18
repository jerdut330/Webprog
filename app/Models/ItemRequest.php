<?php

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Notifications\ExchangeNotice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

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

    // Requests shown on the dashboard: still active, or about an item that is not hidden.
    public function scopeForDashboard(Builder $query): void
    {
        $query->with(['item.owner', 'requester'])->latest('id')
            ->where(fn ($requests) => $requests->active()->orWhereHas('item', fn ($items) => $items->visible()));
    }

    public function withLockedExchange(callable $apply): mixed
    {
        return DB::transaction(fn () => $apply($this->lockForChange()));
    }

    /**
     * Load this request again with a row lock on it and on its item.
     * Call it inside DB::transaction(). If two people click at the same
     * time, the second one waits here and then sees the new status.
     */
    public function lockForChange(?string $ability = null): self
    {
        // Always lock the item first, then the request, so two actions never wait on each other.
        $item = Item::lockForUpdate()->findOrFail($this->item_id);
        $exchange = $item->requests()->lockForUpdate()->findOrFail($this->id);
        $exchange->setRelation('item', $item);

        if ($ability) {
            // Check the policy again on the fresh, locked data.
            Gate::authorize($ability, $exchange);
        }

        return $exchange;
    }

    /** Owner accepts: reserve the item, give a pickup PIN, reject everyone else. */
    public function accept(): void
    {
        DB::transaction(function () {
            $exchange = $this->lockForChange('accept');
            $exchange->status = RequestStatus::Accepted;
            $exchange->issuePin();
            $exchange->save();

            $item = $exchange->item;
            $item->status = ItemStatus::Reserved;
            $item->save();
            $exchange->requester->notify(new ExchangeNotice($item, 'Request accepted'));

            $others = $item->requests()->where('status', RequestStatus::Pending)->with('requester')->get();
            foreach ($others as $other) {
                $other->setRelation('item', $item)->markRejected();
            }
        });
    }

    /** Owner rejects one pending request. */
    public function reject(): void
    {
        DB::transaction(function () {
            $this->lockForChange('reject')->markRejected();
        });
    }

    /** Requester takes back their own pending request. */
    public function withdraw(): void
    {
        DB::transaction(function () {
            $exchange = $this->lockForChange('withdraw');
            $exchange->status = RequestStatus::Withdrawn;
            $exchange->save();
        });
    }

    /** Owner or requester cancels an accepted reservation; the item goes back on the board. */
    public function cancel(string $reason): void
    {
        DB::transaction(function () use ($reason) {
            $exchange = $this->lockForChange('cancel');
            $exchange->status = RequestStatus::Cancelled;
            $exchange->cancellation_reason = $reason;
            $exchange->pickup_pin = null;
            $exchange->save();

            $item = $exchange->item;
            $item->status = ItemStatus::Available;
            $item->status = $item->effectiveStatus();
            $item->save();

            $item->owner->notify(new ExchangeNotice($item, 'Reservation cancelled'));
            $exchange->requester->notify(new ExchangeNotice($item, 'Reservation cancelled'));
        });
    }

    /** Send a handover reminder to the other person (at most once every 24 hours). */
    public function sendReminder(User $sender): void
    {
        DB::transaction(function () use ($sender) {
            $exchange = $this->lockForChange('remind');
            if ($exchange->reminderOnCooldown()) {
                throw ValidationException::withMessages([
                    'reminder' => __('A reminder was already sent. You can send another 24 hours after the last one.'),
                ]);
            }

            $exchange->reminded_at = now();
            $exchange->save();

            $item = $exchange->item;
            $recipient = $sender->id === $item->owner_id ? $exchange->requester : $item->owner;
            $recipient->notify(new ExchangeNotice($item, 'Handover reminder'));
        });
    }

    private function markRejected(): void
    {
        $this->status = RequestStatus::Rejected;
        $this->save();
        $this->requester->notify(new ExchangeNotice($this->item, 'Request rejected'));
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
