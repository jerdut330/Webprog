<?php

namespace App\Models;

use App\Enums\ItemCondition;
use App\Actions\OrderedPhotos;
use App\Enums\ItemStatus;
use App\Notifications\ExchangeNotice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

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

    /**
     * Browse page filters. Each "if" adds one WHERE to the query,
     * only when the student filled in that box.
     */
    public function scopeFilter(Builder $query, Request $request, ItemStatus $status): void
    {
        if ($status === ItemStatus::Available) {
            $query->available();
        } elseif ($status === ItemStatus::Expired) {
            $query->expired();
        } else {
            $query->visible()->where('status', $status);
        }

        if ($request->filled('q')) {
            $term = '%'.$request->input('q').'%';
            $query->where(fn ($q) => $q->whereLike('title', $term)->orWhereLike('description', $term));
        }
        if ($request->filled('category_id')) {
            $query->whereRelation('material', 'category_id', $request->integer('category_id'));
        }
        if ($request->filled('material_id')) {
            $query->where('material_id', $request->integer('material_id'));
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->input('condition'));
        }
        if ($request->input('sort') === 'ending_soon') {
            $query->orderByRaw('available_until IS NULL')->orderBy('available_until');
        }
        if ($request->filled('thickness')) {
            $query->where('thickness', $request->float('thickness'));
        }

        // Size Finder: the piece must be at least width x height, in either direction.
        $width = $request->float('width');
        $height = $request->float('height');
        if ($width || $height) {
            $query->where(fn ($size) => $size
                ->where(fn ($q) => $q->where('width', '>=', $width)->where('height', '>=', $height))
                ->orWhere(fn ($q) => $q->where('height', '>=', $width)->where('width', '>=', $height)));
        }
    }

    /** Post a new item (or a leftover of $source). Saves the item and its photos together. */
    public static function publish(User $owner, array $data, array $photos, ?Item $source = null): Item
    {
        return OrderedPhotos::transaction('items', function (OrderedPhotos $saver) use ($owner, $data, $photos, $source) {
            $item = new Item;
            $item->owner()->associate(self::lockOwnerWithWhatsapp($owner));

            if ($source?->exists) {
                $source = Item::lockForUpdate()->findOrFail($source->id);
                Gate::authorize('view', $source);
                Gate::authorize('giveAwayLeftovers', $source);
                $item->source()->associate($source);
            }

            $item->saveListing($data, $photos, $saver);

            return $item;
        });
    }

    /** Edit an item. Saving puts it back on the board as available. */
    public function updateListing(User $editor, array $data, array $photos): void
    {
        OrderedPhotos::transaction('items', function (OrderedPhotos $saver) use ($editor, $data, $photos) {
            self::lockOwnerWithWhatsapp($editor);
            $item = Item::lockForUpdate()->findOrFail($this->id);
            Gate::authorize('update', $item);

            $item->saveListing($data, $photos, $saver);
        });
    }

    /** Delete an item and its photo files. */
    public function remove(): void
    {
        DB::transaction(function () {
            $item = Item::lockForUpdate()->findOrFail($this->id);
            Gate::authorize('delete', $item);
            OrderedPhotos::remove($item->photos());
            $item->delete();
        });
    }

    /** Active requests a viewer may see: the owner sees all, other students only their own. */
    public function activeRequestsFor(?User $viewer)
    {
        if (! $viewer) {
            return collect();
        }

        return $this->requests()->active()->with('requester')
            ->when($viewer->id !== $this->owner_id, fn ($query) => $query->where('requester_id', $viewer->id))
            ->get();
    }

    /** A student asks for this item. The owner gets a notification. */
    public function sendRequest(User $requester, string $message): void
    {
        DB::transaction(function () use ($requester, $message) {
            $item = Item::visible()->lockForUpdate()->findOrFail($this->id);
            Gate::authorize('request', $item);

            $item->requests()->create([
                'requester_id' => $requester->id,
                'message' => $message,
            ]);
            $item->owner->notify(new ExchangeNotice($item, 'New request'));
        });
    }

    /** A student reports this item to the admins. */
    public function report(User $reporter, array $data): void
    {
        DB::transaction(function () use ($reporter, $data) {
            $item = Item::lockForUpdate()->findOrFail($this->id);
            Gate::authorize('view', $item);

            ItemReport::create($data + [
                'item_id' => $item->id,
                'reporter_id' => $reporter->id,
                'item_title' => $item->title,
            ]);
        });
    }

    private function saveListing(array $data, array $photos, OrderedPhotos $saver): void
    {
        $this->fill($data);
        $this->estimated_weight = $this->calculateEstimatedWeight();
        $this->status = ItemStatus::Available;
        $this->save();

        if ($photos) {
            $saver->replace($this->photos(), $photos);
        }
    }

    // Lock the owner row so they can't remove their WhatsApp number while we publish.
    private static function lockOwnerWithWhatsapp(User $owner): User
    {
        $owner = User::lockForUpdate()->findOrFail($owner->id);
        if (! $owner->whatsapp) {
            throw ValidationException::withMessages([
                'whatsapp' => __('Add a WhatsApp number to your profile before publishing.'),
            ]);
        }

        return $owner;
    }
}
