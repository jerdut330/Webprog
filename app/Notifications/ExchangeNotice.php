<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Notifications\Notification;

class ExchangeNotice extends Notification
{
    public function __construct(private Item $item, private string $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['item_id' => $this->item->id, 'message' => $this->message];
    }
}
