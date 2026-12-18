<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\Material;
use App\Models\User;

it('groups my listings by material family with their total weight', function () {
    $owner = User::factory()->create();
    $plywood = Material::create(['name' => 'Plywood', 'density' => 600, 'category_id' => Category::create(['name' => 'Wood'])->id]);

    Item::factory()->for($owner, 'owner')->create(['estimated_weight' => 1.5]);              // Plastic
    Item::factory()->for($owner, 'owner')->create(['material_id' => $plywood->id, 'estimated_weight' => 2]);
    Item::factory()->for($owner, 'owner')->create(['material_id' => $plywood->id, 'estimated_weight' => 9, 'reported_weight' => 3]);
    Item::factory()->create(['material_id' => $plywood->id, 'estimated_weight' => 50]);   // someone else's

    $this->actingAs($owner)->get('/dashboard')->assertOk()
        ->assertViewHas('families', fn ($families) => $families->all() === [
            ['family' => 'Wood', 'count' => 2, 'kg' => 5.0],
            ['family' => 'Plastic', 'count' => 1, 'kg' => 1.5],
        ])
        ->assertSeeInOrder(['My materials by family', 'Wood', '2 listings', '5 kg', 'Plastic', '1 listing', '1.5 kg', 'Total listed', '6.5 kg']);
});

it('hides the family summary until I list something', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
        ->assertDontSee('My materials by family');
});
