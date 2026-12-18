<?php

namespace App\Actions;

use Closure;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderedPhotos
{
    private array $createdPaths = [];

    private function __construct(private string $directory) {}

    public static function transaction(string $directory, Closure $save): mixed
    {
        $photos = new self($directory);
        try {
            return DB::transaction(fn () => $save($photos));
        } catch (Throwable $error) {
            Storage::disk('public')->delete($photos->createdPaths);

            throw $error;
        }
    }

    public function replace(HasMany $photos, array $files): void
    {
        self::remove($photos);

        foreach ($files as $position => $file) {
            $path = $file->store($this->directory, 'public');
            if (! $path) {
                throw ValidationException::withMessages(['photos' => __('Unable to save the photos. Please try again.')]);
            }

            $this->createdPaths[] = $path;
            $photos->create(compact('path', 'position'));
        }
    }

    public static function remove(HasMany $photos): void
    {
        $paths = $photos->pluck('path')->all();
        if ($paths !== []) {
            $photos->delete();
            DB::afterCommit(fn () => Storage::disk('public')->delete($paths));
        }
    }
}
