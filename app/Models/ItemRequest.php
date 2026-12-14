<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemRequest extends Model
{
    protected $fillable = ['requester_id', 'message'];

    protected $hidden = ['message'];

    protected function casts(): array
    {
        return ['status' => RequestStatus::class];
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
}
