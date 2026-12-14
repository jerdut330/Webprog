<?php

use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Faculty;
use App\Models\Item;
use App\Models\Material;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('shows recent available Items and links guests to Browse', function () {
    Item::factory()->create(['title' => 'Clear acrylic for a studio model']);
    Item::factory()->create(['title' => 'Hidden chipboard', 'hidden_at' => now()]);
    Item::factory()->create(['title' => 'Expired plywood', 'available_until' => today()->subDay()]);
    Item::factory()->create(['title' => 'Reserved canvas', 'status' => ItemStatus::Reserved]);

    $this->get('/')->assertOk()
        ->assertSeeText('Clear acrylic for a studio model')
        ->assertDontSeeText('Hidden chipboard')
        ->assertDontSeeText('Expired plywood')
        ->assertDontSeeText('Reserved canvas')
        ->assertSee('href="'.route('items.index').'"', false);

    $this->get(route('items.index'))->assertOk()->assertSeeText('Clear acrylic for a studio model');
});

it('counts original material once across three verified Handovers and ranks the students and faculties', function () {
    Storage::fake('public');
    $design = Faculty::factory()->create(['name' => 'School of Design']);
    $engineering = Faculty::factory()->create(['name' => 'Faculty of Engineering']);
    $originalOwner = User::factory()->for($design)->create(['name' => 'Ari', 'whatsapp' => '6281212345678']);
    $firstReceiver = User::factory()->for($design)->create(['name' => 'Vina', 'whatsapp' => '6281212345679']);
    $secondReceiver = User::factory()->for($engineering)->create(['name' => 'Dimas', 'whatsapp' => '6281212345680']);
    $category = Category::create(['name' => 'Test sheets']);
    $material = Material::create(['category_id' => $category->id, 'name' => 'Studio sheet', 'density' => 1000]);

    $original = Item::factory()->for($originalOwner, 'owner')->for($material)->create([
        'title' => 'Original studio sheet',
        'width' => 50, 'height' => 20, 'thickness' => 10, 'quantity' => 1,
        'estimated_weight' => 1, 'reported_weight' => 4,
    ]);

    $completeHandover = function (Item $item, User $owner, User $receiver): void {
        $page = route('items.show', $item);
        $this->actingAs($receiver)->post(route('requests.store', $item), [
            'message' => 'This material will go into my studio model.',
        ])->assertRedirect($page);
        $requestPage = $this->actingAs($owner)->get($page)->assertOk();
        expect(preg_match('~action="([^"]+/requests/\d+)/accept"~', $requestPage->getContent(), $form))->toBe(1);
        $this->post($form[1].'/accept')->assertRedirect($page);

        $pickupPage = $this->actingAs($receiver)->get($page)->assertOk();
        expect(preg_match('~Pickup PIN</span>\s*<strong[^>]*>([0-9]{4})</strong>~', $pickupPage->getContent(), $pickup))->toBe(1);
        $this->actingAs($owner)->post($form[1].'/verify', ['pickup_pin' => $pickup[1]])
            ->assertRedirect($page)->assertSessionHas('status', 'Handover completed.');
    };

    $offerLeftover = function (Item $source, User $owner, string $title, int $width) use ($material): Item {
        $response = $this->actingAs($owner)->post(route('items.leftovers.store', $source), [
            'title' => $title,
            'description' => 'An intact piece left from a studio project.',
            'material_id' => $material->id,
            'condition' => 'used',
            'width' => $width,
            'height' => 20,
            'thickness' => 10,
            'quantity' => 1,
            'pickup_spot' => 'Library entrance',
            'photos' => [new UploadedFile(database_path('seeders/photos/acrylic.jpg'), 'offcut.jpg', 'image/jpeg', null, true)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Item::findOrFail(basename($response->headers->get('Location')));
    };

    $completeHandover($original, $originalOwner, $firstReceiver);
    $firstLeftover = $offerLeftover($original, $firstReceiver, 'First leftover cut', 20);
    $completeHandover($firstLeftover, $firstReceiver, $secondReceiver);
    $secondLeftover = $offerLeftover($firstLeftover, $secondReceiver, 'Second leftover cut', 10);
    $completeHandover($secondLeftover, $secondReceiver, $firstReceiver);

    $project = $this->actingAs($firstReceiver)->post(route('projects.store'), [
        'title' => 'Daylight pavilion',
        'caption' => 'A study model using both pieces I received.',
        'submission_key' => (string) Str::uuid(),
        'item_ids' => [$original->id, $secondLeftover->id],
        'photos' => [new UploadedFile(database_path('seeders/photos/model.jpg'), 'pavilion.jpg', 'image/jpeg', null, true)],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('logout'))->assertRedirect();

    $assertImpact = function (string $url, array $metrics): void {
        $page = $this->get($url)->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $pageText = new DOMXPath($document);

        foreach ($metrics as $label => $value) {
            $definition = $pageText->evaluate("normalize-space(//dt[normalize-space(.)='$label']/following-sibling::dd[1])");
            expect($definition)->toBe($value);
        }
    };

    $assertImpact(route('home'), ['Materials Saved' => '1 kg', 'Verified Handovers' => '3', 'Remade projects' => '1']);
    $this->get(route('home'))->assertSeeText('Daylight pavilion');

    $assertImpact(route('profiles.show', $originalOwner), [
        'Materials Saved' => '1 kg', 'Eco Points' => '15', 'Verified Handovers' => '1', 'Remade projects' => '0',
    ]);
    $assertImpact(route('profiles.show', $firstReceiver), [
        'Materials Saved' => '0 kg', 'Eco Points' => '31', 'Verified Handovers' => '3', 'Remade projects' => '1',
    ]);
    $assertImpact(route('profiles.show', $secondReceiver), [
        'Materials Saved' => '0 kg', 'Eco Points' => '13', 'Verified Handovers' => '2', 'Remade projects' => '0',
    ]);

    $this->get(route('leaderboard.index'))->assertOk()
        ->assertSeeTextInOrder([
            'Faculty rankings', 'School of Design', '46', '1 kg', 'Faculty of Engineering', '13', '0 kg',
            'Student rankings', 'Vina', '31', '0 kg', 'Ari', '15', '1 kg', 'Dimas', '13', '0 kg',
        ]);

    $this->actingAs($secondReceiver)->post(route('items.reports.store', $original), ['reason' => 'unsafe'])
        ->assertRedirect(route('items.show', $original))->assertSessionHasNoErrors();
    $admin = User::factory()->create(['is_admin' => true]);
    $reports = $this->actingAs($admin)->get(route('admin.index'))->assertOk();
    expect(preg_match('~action="([^"]+/admin/reports/\d+)"~', $reports->getContent(), $report))->toBe(1);
    $this->patch($report[1], ['action' => 'hide'])->assertRedirect(route('admin.index'));
    $this->post(route('logout'))->assertRedirect();

    $this->get(route('items.show', $original))->assertNotFound();
    $this->get($project->headers->get('Location'))->assertOk()->assertDontSeeText($original->title);
    $assertImpact(route('home'), ['Materials Saved' => '1 kg', 'Verified Handovers' => '3', 'Remade projects' => '1']);
    $assertImpact(route('profiles.show', $originalOwner), [
        'Materials Saved' => '1 kg', 'Eco Points' => '15', 'Verified Handovers' => '1', 'Remade projects' => '0',
    ]);
    $this->get(route('profiles.show', $originalOwner))->assertOk()->assertDontSeeText($original->title);
    $this->get(route('leaderboard.index'))->assertOk()
        ->assertSeeTextInOrder(['School of Design', '46', '1 kg']);

    $this->actingAs($firstReceiver)->delete($project->headers->get('Location'))->assertRedirect();
    $this->post(route('logout'))->assertRedirect();
    $assertImpact(route('home'), ['Materials Saved' => '1 kg', 'Verified Handovers' => '3', 'Remade projects' => '0']);
    $this->get(route('home'))->assertDontSeeText('Daylight pavilion');
});
