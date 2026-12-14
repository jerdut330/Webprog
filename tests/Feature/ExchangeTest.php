<?php

use App\Models\Item;
use App\Models\User;

it('shows the signed-in student their Eco Points and items', function () {
    $mine = Item::factory()->create();
    $other = Item::factory()->create();

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->actingAs($mine->owner)->get('/dashboard')->assertOk()
        ->assertSeeText('0 Eco Points')->assertSeeText('My Items')
        ->assertSeeText($mine->title)->assertDontSeeText($other->title);
});
