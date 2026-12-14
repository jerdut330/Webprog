<?php

namespace App\Models;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'project_of_origin', 'material_id', 'condition',
        'width', 'height', 'thickness', 'quantity', 'pickup_spot', 'reported_weight', 'available_until'];

    protected $attributes = ['status' => 'available'];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'condition' => ItemCondition::class,
            'available_until' => 'date',
            'given_at' => 'datetime',
            'hidden_at' => 'datetime',
            'width' => 'float',
            'height' => 'float',
            'thickness' => 'float',
            'estimated_weight' => 'float',
            'reported_weight' => 'float',
        ];
    }

    public function calculateEstimatedWeight(): float
    {
        return ($this->width / 100) * ($this->height / 100) * ($this->thickness / 1000)
            * $this->material->density * $this->quantity;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_item_id');
    }

    public function leftovers(): HasMany
    {
        return $this->hasMany(self::class, 'source_item_id');
    }

    public function remadePosts(): BelongsToMany
    {
        return $this->belongsToMany(RemadePost::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ItemPhoto::class)->orderBy('position')->orderBy('id');
    }

    public function effectiveStatus(): ItemStatus
    {
        return $this->status === ItemStatus::Available && $this->available_until?->isBefore(today())
            ? ItemStatus::Expired : $this->status;
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereNull('items.hidden_at');
    }

    public function scopeReceivedBy(Builder $query, User $receiver): void
    {
        $query->whereBelongsTo($receiver, 'receiver')
            ->where('items.status', ItemStatus::Given)
            ->whereNotNull('items.given_at');
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->visible()->where('status', ItemStatus::Available)
            ->where(fn ($q) => $q->whereNull('available_until')->orWhere('available_until', '>=', today()->toDateString()));
    }

    public function scopeExpired(Builder $query): void
    {
        $query->visible()->where(fn ($items) => $items
            ->where('status', ItemStatus::Expired)
            ->orWhere(fn ($items) => $items->where('status', ItemStatus::Available)
                ->where('available_until', '<', today()->toDateString())));
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ItemRequest::class);
    }
}
