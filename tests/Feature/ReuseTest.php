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
