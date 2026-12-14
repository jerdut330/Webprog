<?php

use App\Enums\ItemStatus;
use App\Models\Item;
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
