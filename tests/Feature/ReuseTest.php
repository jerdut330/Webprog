<?php

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Material;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('public');
    $this->receiver = User::factory()->create(['whatsapp' => '628199998876']);
    $this->received = Item::factory()->count(3)->create([
        'receiver_id' => $this->receiver->id,
        'given_at' => now()->subYear(),
        'status' => ItemStatus::Given,
    ]);
});

function remadeProject(array $items, string $title = 'Courtyard model'): array
{
    return [
        'submission_key' => (string) Str::uuid(),
        'title' => $title,
        'caption' => 'The clear walls catch the afternoon light.',
        'item_ids' => $items,
        'photos' => [new UploadedFile(database_path('seeders/photos/model.jpg'), 'model.jpg', 'image/jpeg', null, true)],
    ];
}

it('credits each published Remade Post once, even with multiple sources or a repeated submission', function () {
    $data = remadeProject($this->received->modelKeys());
    $this->actingAs($this->receiver)->get('/projects/create')->assertOk()->assertSeeText($this->received->first()->title);
    $url = $this->post('/projects', $data)->assertSessionHasNoErrors()->assertRedirect()->headers->get('Location');
    $this->post('/projects', $data)->assertRedirect($url);
    $this->get('/dashboard')->assertSeeText('15 Eco Points');

    $this->post('/projects', remadeProject([$this->received->first()->id], 'Night lights'))->assertSessionHasNoErrors();
    $this->get('/dashboard')->assertSeeText('30 Eco Points');
    auth()->logout();
    $this->get($url)->assertOk()->assertSeeText('Courtyard model')->assertSeeText($data['caption'])
        ->assertSeeText($this->receiver->name)->assertSeeText($this->received->pluck('title')->all())
        ->assertSee('/storage/projects/')->assertDontSee($this->receiver->whatsapp);
});

it('lets only the author edit a project and reverses the reward exactly once after deletion', function () {
    $this->actingAs($this->receiver);
    $original = remadeProject([$this->received[0]->id]);
    $url = $this->post('/projects', $original)->assertSessionHasNoErrors()
        ->assertRedirect()->headers->get('Location');
    $this->post('/projects', remadeProject([$this->received[0]->id], 'Night lights'))->assertSessionHasNoErrors();

    $this->actingAs($this->received[0]->owner)->get($url.'/edit')->assertForbidden();
    $this->put($url, ['title' => 'Changed by owner'])->assertForbidden();
    $this->delete($url)->assertForbidden();

    $this->actingAs($this->receiver)->get($url.'/edit')->assertOk();
    $this->put($url, [
        'title' => 'Courtyard at dusk',
        'caption' => 'The project now uses low-energy lighting.',
        'item_ids' => [$this->received[1]->id],
    ])->assertSessionHasNoErrors()->assertRedirect($url);
    $this->get($url)->assertSeeText('Courtyard at dusk')->assertSee('/storage/projects/')
        ->assertSeeText($this->received[0]->title)->assertDontSeeText($this->received[1]->title);
    $this->get('/dashboard')->assertSeeText('30 Eco Points');

    $this->delete($url)->assertRedirect();
    $this->delete($url)->assertNotFound();
    $this->get($url)->assertNotFound();
    $this->post('/projects', $original)->assertRedirect();
    $this->get('/dashboard')->assertSeeText('15 Eco Points');
    $this->get('/items/'.$this->received[0]->id)->assertOk()->assertSeeText($this->received[0]->title);
});

it('lets only a verified receiver offer leftovers independently of a project', function () {
    $source = $this->received[0];
    $start = '/items/'.$source->id.'/leftovers/create';
    $submit = '/items/'.$source->id.'/leftovers';
    $differentMaterial = Material::create(['name' => 'PVC sheet', 'category_id' => $source->material->category_id, 'density' => 1400]);
    $data = [
        'title' => 'Smaller pieces from the courtyard',
        'description' => 'Two clean pieces remain after cutting out the model walls.',
        'material_id' => $source->material_id,
        'condition' => 'used',
        'width' => 4,
        'height' => 5,
        'thickness' => $source->thickness,
        'quantity' => 2,
        'pickup_spot' => 'Studio entrance',
        'photos' => [new UploadedFile(database_path('seeders/photos/acrylic.jpg'), 'scraps.jpg', 'image/jpeg', null, true)],
    ];

    $this->actingAs($source->owner)->get($start)->assertForbidden();
    $this->post($submit, $data)->assertForbidden();
    $this->actingAs($this->receiver)->get($start)->assertOk()
        ->assertSeeText('Give Away Leftovers')
        ->assertSeeText($source->material->name)
        ->assertSeeText($source->material->category->name)
        ->assertSee('value="'.$source->width.'"', false);
    $this->from($start)->post($submit, [...$data, 'material_id' => $differentMaterial->id])
        ->assertSessionHasErrors('material_id');

    $url = $this->post($submit, $data)->assertSessionHasNoErrors()->assertRedirect()
        ->headers->get('Location');
    $this->get($url)->assertOk()->assertSeeText($data['title'])->assertSeeText($this->receiver->name)
        ->assertSeeText($source->title)->assertSeeText('4 × 5 cm');
    $this->get('/items/'.$source->id)->assertOk()->assertSeeText($data['title']);

    $project = $this->post('/projects', remadeProject([$source->id]))->assertRedirect()->headers->get('Location');
    $this->get($project)->assertSeeText($data['title'])->assertSeeText($source->title);
    $this->delete($project)->assertRedirect();
    $this->get('/items/'.$source->id)->assertOk()->assertSeeText($data['title']);
    $this->get($url)->assertOk()->assertSeeText($source->title);
});

it('lets guests filter the Remade Gallery by visible material, faculty and publication date', function () {
    $acrylic = $this->received[0]->material;
    $balsa = Material::create(['name' => 'Balsa Wood', 'category_id' => $acrylic->category_id, 'density' => 170]);
    $secondAuthor = User::factory()->create();
    $secondSource = Item::factory()->create([
        'receiver_id' => $secondAuthor->id,
        'given_at' => now(),
        'status' => ItemStatus::Given,
        'material_id' => $balsa->id,
    ]);

    $this->actingAs($this->receiver);
    $firstProject = $this->post('/projects', remadeProject([$this->received[0]->id], 'Courtyard model'))
        ->assertSessionHasNoErrors()->assertRedirect()->headers->get('Location');
    $this->travel(1)->minute();
    $this->actingAs($secondAuthor)->post('/projects', remadeProject([$secondSource->id], 'Wooden pavilion'))
        ->assertSessionHasNoErrors()->assertRedirect();
    auth()->logout();

    $this->get('/projects')->assertOk()->assertSeeTextInOrder(['Wooden pavilion', 'Courtyard model'])
        ->assertSeeText($secondAuthor->name)->assertSeeText($secondAuthor->faculty->name)
        ->assertSeeText(now()->format('j M Y'))->assertSee('/storage/projects/');
    $this->get('/projects?sort=oldest')->assertSeeTextInOrder(['Courtyard model', 'Wooden pavilion']);
    $this->get('/projects?material_id='.$acrylic->id.'&faculty_id='.$this->receiver->faculty_id)
        ->assertSeeText('Courtyard model')->assertDontSeeText('Wooden pavilion');
    $this->get('/projects?faculty_id='.$secondAuthor->faculty_id)
        ->assertSeeText('Wooden pavilion')->assertDontSeeText('Courtyard model');

    $source = $this->received[0];
    $source->forceFill(['hidden_at' => now()])->save();
    $this->get('/projects?material_id='.$acrylic->id)->assertDontSeeText('Courtyard model');
    $this->get($firstProject)->assertOk()->assertDontSeeText($source->title);
});

it('gives a receiver Dashboard links to publish, manage projects and give away leftovers', function () {
    $source = $this->received[0];
    $this->actingAs($this->receiver)->get('/dashboard')->assertOk()
        ->assertSee('/projects/create')->assertSeeText($source->title)
        ->assertSee('/items/'.$source->id.'/leftovers/create');

    $project = $this->post('/projects', remadeProject([$source->id]))->assertRedirect()->headers->get('Location');
    $this->get('/dashboard')->assertSeeText('Courtyard model')->assertSee($project);
});

it('only accepts visible items received through verified handovers as project sources', function () {
    $oscar = User::factory()->create();
    $differentReceiver = Item::factory()->create([
        'receiver_id' => $oscar->id,
        'given_at' => now(),
        'status' => ItemStatus::Given,
    ]);
    $unverified = Item::factory()->create([
        'receiver_id' => $this->receiver->id,
        'status' => ItemStatus::Given,
    ]);
    $hidden = Item::factory()->create([
        'receiver_id' => $this->receiver->id,
        'given_at' => now(),
        'status' => ItemStatus::Given,
        'hidden_at' => now(),
    ]);

    $this->get('/projects/create')->assertRedirect('/login');
    $this->actingAs($this->receiver)->get('/projects/create')->assertOk()
        ->assertDontSeeText($differentReceiver->title)->assertDontSeeText($unverified->title)
        ->assertDontSeeText($hidden->title);
    $this->post('/projects', remadeProject([$this->received[0]->id, $differentReceiver->id]))
        ->assertSessionHasErrors('item_ids');
    $this->post('/projects', remadeProject([$unverified->id]))->assertSessionHasErrors('item_ids');
    $this->post('/projects', remadeProject([$hidden->id]))->assertSessionHasErrors('item_ids');
    $this->get('/items/'.$hidden->id.'/leftovers/create')->assertNotFound();
    $this->get('/dashboard')->assertSeeText('0 Eco Points')->assertDontSeeText($hidden->title);
});
