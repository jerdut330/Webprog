<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RemadePost extends Model
{
    use SoftDeletes;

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
}
