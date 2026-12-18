<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Category extends Model
{
    protected $fillable = ['name'];

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /** Delete the category, but only when no material uses it. */
    public function deleteIfUnused(): void
    {
        DB::transaction(function () {
            $category = Category::lockForUpdate()->findOrFail($this->id);
            if ($category->materials()->exists()) {
                throw ValidationException::withMessages(['category' => __('Categories with Materials cannot be removed.')]);
            }
            $category->delete();
        });
    }
}
