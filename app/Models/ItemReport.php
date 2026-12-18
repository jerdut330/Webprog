<?php

namespace App\Models;

use App\Enums\ItemReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ItemReport extends Model
{
    protected $fillable = ['item_id', 'reporter_id', 'item_title', 'reason', 'description'];

    protected function casts(): array
    {
        return ['reason' => ItemReportReason::class, 'reviewed_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Admin marks the report as reviewed. With $hide the item is also hidden
     * and its photos move from the public disk to a private folder.
     * If anything fails, the photos are moved back.
     */
    public function markReviewed(bool $hide): void
    {
        $archivedPhotos = [];
        try {
            DB::transaction(function () use ($hide, &$archivedPhotos) {
                // Lock the Item before the report, in the same order as an Item deletion.
                $item = $hide && $this->item_id !== null
                    ? Item::query()->lockForUpdate()->find($this->item_id)
                    : null;
                $currentReport = ItemReport::query()->lockForUpdate()->findOrFail($this->id);

                if ($hide) {
                    if ($item === null) {
                        throw ValidationException::withMessages(['action' => __('This Item has already been removed.')]);
                    }

                    self::archivePhotos($item, $archivedPhotos);
                    if ($item->hidden_at === null) {
                        $item->hidden_at = now();
                        $item->save();
                    }
                }

                if ($currentReport->reviewed_at === null) {
                    $currentReport->reviewed_at = now();
                    $currentReport->save();
                }
            });
        } catch (Throwable $error) {
            if ($archivedPhotos !== []) {
                self::restorePhotos($this->item_id, $archivedPhotos);
            }

            throw $error;
        }
    }

    private static function archivePhotos(Item $item, array &$archivedPhotos): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($item->photos()->pluck('path') as $path) {
            if (! $public->exists($path)) {
                continue;
            }

            $archivedPath = 'hidden-items/'.$path;
            $contents = $public->get($path);
            if ($contents === null || ! $private->put($archivedPath, $contents)) {
                throw ValidationException::withMessages(['action' => __('Unable to archive the Item photos. Please try again.')]);
            }

            $archivedPhotos[$path] = $archivedPath;
            if (! $public->delete($path)) {
                throw ValidationException::withMessages(['action' => __('Unable to remove the public Item photos. Please try again.')]);
            }
        }
    }

    private static function restorePhotos(int $itemId, array $archivedPhotos): void
    {
        DB::transaction(function () use ($itemId, $archivedPhotos) {
            $item = Item::visible()->lockForUpdate()->find($itemId);
            if ($item === null) {
                return;
            }

            $public = Storage::disk('public');
            $private = Storage::disk('local');

            foreach ($item->photos()->pluck('path')->intersect(array_keys($archivedPhotos)) as $path) {
                $archivedPath = $archivedPhotos[$path];
                $contents = $private->get($archivedPath);
                if ($public->exists($path) || ($contents !== null && $public->put($path, $contents))) {
                    $private->delete($archivedPath);
                }
            }
        });
    }
}
