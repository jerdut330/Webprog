<?php

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

function scrapPhoto(string $name = 'scrap.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
    ));
}

it('requires photos for scraps, accepts up to five valid images, and retains them on a text edit', function () {
    Storage::fake('public');
    $this->seed(CatalogSeeder::class);
    $this->actingAs(User::factory()->create(['whatsapp' => '6281312345678']));
    $scraps = ['condition' => 'scraps'] + acrylicBundle();
    $this->post('/items', $scraps)->assertSessionHasErrors('photos');
    $this->post('/items', $scraps + ['photos' => [UploadedFile::fake()->createWithContent('invalid.png', 'text')]])
        ->assertSessionHasErrors('photos.0');
    $this->post('/items', $scraps + ['photos' => [scrapPhoto()->size(2049)]])->assertSessionHasErrors('photos.0');
    $photos = array_map(fn ($i) => scrapPhoto($i.'.png'), range(1, 6));
    $this->post('/items', $scraps + ['photos' => $photos])->assertSessionHasErrors('photos');
    array_pop($photos);
    $url = $this->post('/items', $scraps + ['photos' => $photos])->assertRedirect()->headers->get('Location');
    $this->put($url, $scraps)->assertRedirect($url);
    $this->get($url)->assertOk()->assertSeeInOrder(array_map(fn ($photo) => $photo->hashName(), $photos));
});


it('excludes expired offers the day after the deadline and lets the owner republish with a new date', function () {
    $owner = User::factory()->create(['whatsapp' => '6281234567800']);
    $item = Item::factory()->for($owner, 'owner')->create(['title' => 'Thin sheet', 'available_until' => today()]);
    $url = route('items.show', $item);
    $this->get('/items')->assertSee('Thin sheet');
    $this->travelTo(today()->addDay()->startOfDay());
    $this->get('/items')->assertDontSee('Thin sheet');
    $this->get('/items?status=expired')->assertSee('Thin sheet')->assertSee('Expired');
    $this->actingAs($owner)->get($url)->assertSee('Republish');
    $this->put($url, acrylicBundle())->assertSessionHasErrors('available_until');
    $this->put($url, acrylicBundle() + ['available_until' => today()->addDay()->toDateString()])->assertRedirect($url);
    $this->get('/items')->assertSee('Five clear sheets');
});
