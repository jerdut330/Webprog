<?php

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

it('shows guests the available catalog and keeps hidden and claimed items out', function () {
    $offered = Item::factory()->create(['title' => 'Foam for mockups']);
    Item::factory()->create(['title' => 'Removed offer', 'hidden_at' => now()]);
    Item::factory()->create(['title' => 'Claimed offer', 'status' => ItemStatus::Given]);

    $this->get('/items')->assertOk()->assertSee('Foam for mockups')
        ->assertSee(route('items.show', $offered))->assertDontSee('Removed offer')->assertDontSee('Claimed offer');
});

function acrylicBundle(): array
{
    return [
        'title' => 'Five clear sheets', 'description' => 'Cut for studio work', 'condition' => 'like_new',
        'material_id' => Material::where('name', 'Acrylic')->firstOrFail()->id, 'width' => 30, 'height' => 20,
        'quantity' => 5, 'thickness' => 3, 'pickup_spot' => 'Library', 'project_of_origin' => 'Studio 1',
    ];
}

it('publishes a whole bundle with derived category and weight while protecting owner contact', function () {
    $this->seed(CatalogSeeder::class);
    $owner = User::factory()->create(['whatsapp' => '6281245678888']);
    $this->actingAs($owner)->get('/items/create')->assertOk()->assertSee('Acrylic');
    $response = $this->post('/items', acrylicBundle() + ['estimated_weight' => 88, 'status' => 'given']);
    $response->assertSessionHasNoErrors()->assertRedirect();
    auth()->logout();
    $this->get($response->headers->get('Location'))->assertOk()->assertSee('Five clear sheets')
        ->assertSee('Plastic')->assertSee('Acrylic')->assertSee('Like new')->assertSee('Studio 1')
        ->assertSee('5 pieces')->assertSee('Library')->assertSee('Available')->assertSee('30 × 20 cm')
        ->assertSee('3 mm')->assertSee('Estimated Weight')->assertSee('1.062 kg')->assertSee($owner->name)
        ->assertDontSee($owner->email)->assertDontSee($owner->whatsapp);
});


it('requires sign in and a WhatsApp number on the owner profile before publishing', function () {
    $this->seed(CatalogSeeder::class);
    $this->post('/items', acrylicBundle())->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post('/items', acrylicBundle() + ['whatsapp' => '628143567890'])
        ->assertSessionHasErrors('whatsapp');
    $this->get('/items')->assertDontSee('Five clear sheets');
});

it('lets only the owner correct or remove an unclaimed item and labels owner-reported weight', function () {
    $owner = User::factory()->create(['whatsapp' => '6281234567890']);
    $item = Item::factory()->for($owner, 'owner')->create();
    $url = route('items.show', $item);
    $this->actingAs(User::factory()->create())->get($url.'/edit')->assertForbidden();
    $this->put($url, acrylicBundle())->assertForbidden();
    $this->delete($url)->assertForbidden();
    $this->actingAs($owner)->get($url.'/edit')->assertOk()->assertSee($item->title);
    $this->put($url, acrylicBundle() + ['reported_weight' => '1.20'])->assertRedirect($url);
    $this->get($url)->assertSee('Five clear sheets')->assertSee('Owner-Reported Weight')
        ->assertSee('1.20 kg')->assertDontSee('1.062 kg');
    $this->delete($url)->assertRedirect(route('items.index'));
    $this->get($url)->assertNotFound();
});
