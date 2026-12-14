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

it('checks both orientations at exact thickness and labels only rotated matches', function () {
    foreach ([
        ['Rotate this', 20, 35, 3], ['Straight cut', 35, 25, 3],
        ['Too narrow', 40, 15, 3], ['Too thick', 35, 25, 4],
    ] as [$title, $width, $height, $thickness]) {
        Item::factory()->create(compact('title', 'width', 'height', 'thickness'));
    }
    $results = $this->get('/items?width=30&height=20&thickness=3')->assertOk();
    $results->assertSeeInOrder(['Straight cut', 'Rotate this', 'Fits when rotated'])
        ->assertDontSee('Too narrow')->assertDontSee('Too thick');
    expect(substr_count($results->getContent(), 'Fits when rotated'))->toBe(1);
    $this->get('/items?width=40')->assertSee('Too narrow')->assertDontSee('Straight cut');
    $this->get('/items?height=40')->assertSee('Too narrow')->assertSee('Fits when rotated');
});

it('combines search, category, material, condition, status and size across deadline-sorted pages', function () {
    $this->seed(CatalogSeeder::class);
    $acrylic = Material::where('name', 'Acrylic')->firstOrFail();
    $criteria = [
        'q' => 'studio', 'category_id' => $acrylic->category_id, 'material_id' => $acrylic->id,
        'condition' => 'used', 'status' => 'reserved', 'width' => 30, 'sort' => 'ending_soon',
    ];
    $matching = ['status' => ItemStatus::Reserved, 'description' => 'For studio work'];
    Item::factory()->create(['title' => 'No deadline'] + $matching);
    Item::factory()->count(10)->create(['title' => 'Next week', 'available_until' => today()->addWeek()] + $matching);
    Item::factory()->create(['title' => 'Studio kit', 'description' => 'Small model', 'available_until' => today()] + $matching);
    Item::factory()->create(['title' => 'Tomorrow', 'available_until' => today()->addDay()] + $matching);
    Item::factory()->create(['title' => 'Wrong condition', 'condition' => 'new'] + $matching);
    Item::factory()->create(['title' => 'Wrong material', 'material_id' => Material::where('name', 'PVC sheet')->value('id')] + $matching);
    Item::factory()->create(['title' => 'Unrelated', 'description' => 'Small model'] + $matching);
    Item::factory()->create(['title' => 'Wrong status', 'status' => 'given'] + $matching);

    $url = '/items?'.http_build_query($criteria);
    $this->get($url)->assertOk()->assertSeeInOrder(['Studio kit', 'Tomorrow', 'Next week'])
        ->assertDontSee('No deadline')->assertDontSee('Wrong')->assertDontSee('Unrelated')
        ->assertSee('q=studio')->assertSee('page=2');
    $this->get($url.'&page=2')->assertSee('No deadline')->assertDontSee('Next week');
    $this->get('/items?'.http_build_query(['category_id' => Material::where('name', 'MDF')->value('category_id')] + $criteria))
        ->assertDontSee('Studio kit');
});

it('links given items from owner profiles and keeps hidden items private even by direct link', function () {
    $owner = User::factory()->create();
    $given = Item::factory()->for($owner, 'owner')->create(['title' => 'Model floor', 'status' => ItemStatus::Given]);
    $hidden = Item::factory()->for($owner, 'owner')->create(['title' => 'Hidden offer', 'hidden_at' => now()]);
    $this->get(route('profiles.show', $owner))->assertOk()->assertSee('Model floor')
        ->assertSee(route('items.show', $given))->assertDontSee('Hidden offer');
    $this->get(route('items.show', $hidden))->assertNotFound();
    $this->get(route('items.show', $given))->assertOk()->assertSee('Given');
    $this->actingAs($owner)->delete(route('items.destroy', $given))->assertForbidden();
});
