<?php

use App\Enums\ItemStatus;
use App\Models\Item;

it('shows guests the available catalog and keeps hidden and claimed items out', function () {
    $offered = Item::factory()->create(['title' => 'Foam for mockups']);
    Item::factory()->create(['title' => 'Removed offer', 'hidden_at' => now()]);
    Item::factory()->create(['title' => 'Claimed offer', 'status' => ItemStatus::Given]);

    $this->get('/items')->assertOk()->assertSee('Foam for mockups')
        ->assertSee(route('items.show', $offered))->assertDontSee('Removed offer')->assertDontSee('Claimed offer');
});
