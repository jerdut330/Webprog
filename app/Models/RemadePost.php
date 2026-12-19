<?php

namespace App\Models;

use App\Actions\OrderedPhotos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemadePost extends Model
{
    use SoftDeletes;

    // Eco Points for sharing what you made.
    public const PUBLISH_POINTS = 15;

    protected $fillable = ['title', 'caption', 'submission_key'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RemadePostPhoto::class)->orderBy('position')->orderBy('id');
    }

    // The materials this project was made from, each named once (uses the loaded items).
    public function materialNames(): Collection
    {
        return $this->items->pluck('material.name')->unique();
    }

    /**
     * Publish a Remade post from items the author received.
     * submission_key stops a double click from posting twice.
     */
    public static function publish(User $author, array $data): RemadePost
    {
        return OrderedPhotos::transaction('projects', function (OrderedPhotos $saver) use ($author, $data) {
            User::lockForUpdate()->findOrFail($author->id);

            $previous = RemadePost::withTrashed()->whereBelongsTo($author, 'author')
                ->where('submission_key', $data['submission_key'])->first();
            if ($previous) {
                return $previous;
            }

            $items = Item::visible()->receivedBy($author)->whereKey($data['item_ids'])->lockForUpdate()->get();
            if ($items->count() !== count($data['item_ids'])) {
                throw ValidationException::withMessages([
                    'item_ids' => __('Choose only items you received through a verified handover.'),
                ]);
            }

            $project = new RemadePost($data);
            $project->author()->associate($author);
            $project->save();
            $project->items()->attach($items->modelKeys());
            $saver->replace($project->photos(), $data['photos']);

            $author->pointEntries()->create([
                'reason' => 'remade_published',
                'points' => self::PUBLISH_POINTS,
                'remade_post_id' => $project->id,
            ]);

            return $project;
        });
    }

    /** Change the title, caption and (if sent) the photos. */
    public function updatePost(array $data): void
    {
        OrderedPhotos::transaction('projects', function (OrderedPhotos $saver) use ($data) {
            $project = RemadePost::lockForUpdate()->findOrFail($this->id);
            $project->update($data);

            if (isset($data['photos'])) {
                $saver->replace($project->photos(), $data['photos']);
            }
        });
    }

    /** Delete the post and take back its Eco Points. */
    public function remove(): void
    {
        DB::transaction(function () {
            $project = RemadePost::lockForUpdate()->findOrFail($this->id);
            $project->author->pointEntries()->create([
                'reason' => 'remade_deleted',
                'points' => -self::PUBLISH_POINTS,
                'remade_post_id' => $project->id,
            ]);
            OrderedPhotos::remove($project->photos());
            $project->items()->detach();
            $project->delete();
        });
    }
}
