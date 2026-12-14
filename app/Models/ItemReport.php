<?php

namespace App\Models;

use App\Enums\ItemReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
