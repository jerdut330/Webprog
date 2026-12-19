<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('lets students submit Item Reports with or without a description and keeps reports private', function () {
    $item = Item::factory()->create(['title' => 'Acrylic offcuts for reporting']);
    $reporter = User::factory()->create(['name' => 'Report Author']);
    $admin = User::factory()->create(['is_admin' => true]);
    $itemUrl = '/items/'.$item->id;

    $this->get($itemUrl)->assertOk()->assertDontSee('Report item');
    $this->post($itemUrl.'/reports', ['reason' => 'spam'])->assertRedirect('/login');

    $this->actingAs($reporter)->get($itemUrl)->assertOk()->assertSee('Report item');
    $this->from($itemUrl)->post($itemUrl.'/reports', ['reason' => 'unsupported'])
        ->assertSessionHasErrors('reason', null, 'itemReport');
    $this->post($itemUrl.'/reports', [
        'reason' => 'spam',
        'description' => 'The photos and description advertise a paid service.',
    ])->assertSessionHasNoErrors()->assertRedirect($itemUrl);
    $this->post($itemUrl.'/reports', ['reason' => 'unsafe'])
        ->assertSessionHasNoErrors()->assertRedirect($itemUrl);

    $this->get($itemUrl)->assertOk()->assertDontSee('advertise a paid service');
    $this->get('/admin')->assertForbidden();
    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('Acrylic offcuts for reporting')
        ->assertSee('Report Author')
        ->assertSee('advertise a paid service')
        ->assertSee('Spam')
        ->assertSee('Unsafe material')
        ->assertSee('Pending');
});

it('lets only admins review reports and removes hidden items from direct links, search and profiles', function () {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $item = Item::factory()->create(['title' => 'Misleading plywood bundle']);
    $path = 'items/plywood.jpg';
    $photo = file_get_contents(database_path('seeders/photos/plywood.jpg'));
    $public->put($path, $photo);
    $item->photos()->create(['path' => $path, 'position' => 0]);
    $photoUrl = $public->url($path);
    $reporter = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $report = ItemReport::create([
        'item_id' => $item->id,
        'reporter_id' => $reporter->id,
        'item_title' => $item->title,
        'reason' => 'misleading',
    ]);
    $reportUrl = '/admin/reports/'.$report->id;
    $searchUrl = '/items?q=Misleading+plywood';
    $profileUrl = '/students/'.$item->owner_id;

    $this->get($searchUrl)->assertOk()->assertSee($item->title);
    $this->get($profileUrl)->assertOk()->assertSee($item->title);
    $this->put($reportUrl, ['action' => 'hide'])->assertRedirect('/login');
    $this->actingAs($reporter)->put($reportUrl, ['action' => 'hide'])->assertForbidden();

    $this->actingAs($admin)->put($reportUrl, ['action' => 'review'])
        ->assertSessionHasNoErrors()->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('Reviewed');
    $this->get('/items/'.$item->id)->assertOk()->assertSee($photoUrl);
    $public->assertExists($path);
    $this->put($reportUrl, ['action' => 'hide'])
        ->assertSessionHasNoErrors()->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('Hidden')->assertDontSee($photoUrl);
    $public->assertMissing($path);
    expect($private->get('hidden-items/'.$path))->toBe($photo);

    $this->post('/logout');
    $this->get('/items/'.$item->id)->assertNotFound();
    $this->get($searchUrl)->assertOk()->assertDontSee($item->title);
    $this->get($profileUrl)->assertOk()->assertDontSee($item->title);
    $this->actingAs($reporter)->post('/items/'.$item->id.'/reports', ['reason' => 'spam'])->assertNotFound();
});

it('lets an Admin block a user and stops the blocked account from signing in or reporting', function () {
    $student = User::factory()->create(['name' => 'Student to block']);
    $admin = User::factory()->create(['is_admin' => true]);
    $item = Item::factory()->create();
    $blockUrl = '/admin/users/'.$student->id;
    $reportUrl = '/items/'.$item->id.'/reports';

    $this->actingAs($student)->get('/admin/users')->assertForbidden();
    $this->put($blockUrl, ['is_blocked' => 1])->assertForbidden();
    $this->post($reportUrl, ['reason' => 'spam'])->assertSessionHasNoErrors();

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($student->name);
    $this->put('/admin/users/'.$admin->id, ['is_blocked' => 1])->assertForbidden();
    $this->put($blockUrl)->assertSessionHasErrors('is_blocked');
    $this->put($blockUrl, ['is_blocked' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin/users');
    $this->get('/admin/users')->assertOk()->assertSee('Blocked')->assertSee('Unblock account');

    $this->actingAs($student->fresh())->post($reportUrl, ['reason' => 'spam'])->assertForbidden();
    $this->post('/login', ['email' => $student->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Your account has been blocked.']);
    $this->post('/login', ['email' => $student->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
});

it('lets an Admin unblock a blocked user so they can sign in again', function () {
    $student = User::factory()->create(['is_blocked' => true]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->put('/admin/users/'.$student->id, ['is_blocked' => 0])
        ->assertSessionHasNoErrors()->assertRedirect('/admin/users')->assertSessionHas('status', 'Account unblocked.');
    expect($student->fresh()->is_blocked)->toBeFalse();

    auth()->logout();
    $this->post('/login', ['email' => $student->email, 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($student);
});

it('lets only Admins maintain Categories while protecting Categories in use', function () {
    Item::factory()->create();
    $usedCategory = Category::where('name', 'Plastic')->sole();
    $unusedCategory = Category::create(['name' => 'Ceramics']);
    $admin = User::factory()->create(['is_admin' => true]);
    $student = User::factory()->create();
    $categoriesUrl = '/admin/categories';

    $this->actingAs($student)->get($categoriesUrl)->assertForbidden();
    $this->post($categoriesUrl, ['name' => 'Unauthorized'])->assertForbidden();
    $this->put($categoriesUrl.'/'.$unusedCategory->id, ['name' => 'Unauthorized'])->assertForbidden();
    $this->delete($categoriesUrl.'/'.$unusedCategory->id)->assertForbidden();

    $this->actingAs($admin)->get($categoriesUrl.'/create')->assertOk()->assertSee('Add Category');
    $this->post($categoriesUrl, ['name' => 'Metal'])->assertSessionHasNoErrors()->assertRedirect($categoriesUrl);
    $this->post($categoriesUrl, ['name' => 'Metal'])->assertSessionHasErrors('name');
    $this->get($categoriesUrl)->assertOk()->assertSee('Metal')->assertDontSee('Unauthorized');

    $this->get($categoriesUrl.'/'.$usedCategory->id.'/edit')->assertOk()->assertSee('Plastic');
    $this->put($categoriesUrl.'/'.$usedCategory->id, ['name' => 'Plastics and composites'])
        ->assertSessionHasNoErrors()->assertRedirect($categoriesUrl);
    $this->delete($categoriesUrl.'/'.$usedCategory->id)->assertSessionHasErrors('category');
    $this->delete($categoriesUrl.'/'.$unusedCategory->id)->assertSessionHasNoErrors()->assertRedirect($categoriesUrl);
    $this->get($categoriesUrl)->assertOk()->assertSee('Plastics and composites')->assertDontSee('Ceramics');

    $this->post('/logout');
    $this->get('/items')->assertOk()->assertSee('Plastics and composites');
});

it('keeps a submitted Item Report available for review after the owner removes the Item', function () {
    $item = Item::factory()->create(['title' => 'Removed scrap listing']);
    $reporter = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $itemUrl = '/items/'.$item->id;

    $this->actingAs($reporter)->post($itemUrl.'/reports', ['reason' => 'unsafe'])
        ->assertSessionHasNoErrors();
    $this->actingAs($item->owner)->delete($itemUrl)->assertSessionHasNoErrors()->assertRedirect('/items');
    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('Removed scrap listing')
        ->assertSee('Unsafe material')
        ->assertSee('Mark reviewed')
        ->assertDontSee('Hide item');
});

it('lets only participants resolve open requests for hidden items from their Dashboard', function () {
    $owner = User::factory()->create(['whatsapp' => '6281212345678']);
    $requester = User::factory()->create();
    $anotherRequester = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $item = Item::factory()->for($owner, 'owner')->create([
        'title' => 'Reserved canvas under review',
        'pickup_spot' => 'Private Test Pickup Spot',
    ]);
    $pendingItem = Item::factory()->for($owner, 'owner')->create(['title' => 'Pending plywood under review']);
    $itemUrl = route('items.show', $item);
    $pendingUrl = route('items.show', $pendingItem);
    $message = 'My private plans are for a studio project.';

    $this->actingAs($requester)->post(route('requests.store', $item), compact('message'))->assertRedirect($itemUrl);
    $this->post(route('requests.store', $pendingItem), compact('message'))->assertRedirect($pendingUrl);
    $this->actingAs($anotherRequester)->post(route('requests.store', $pendingItem), compact('message'))
        ->assertRedirect($pendingUrl);

    $ownerPage = $this->actingAs($owner)->get($itemUrl)->assertOk();
    expect(preg_match('~action="([^"]+/requests/\d+)/accept"~', $ownerPage->getContent(), $reservation))->toBe(1);
    $this->post($reservation[1].'/accept')->assertRedirect($itemUrl);
    $pickupPage = $this->actingAs($requester)->get($itemUrl)->assertOk();
    expect(preg_match('~Pickup PIN</span>\s*<strong[^>]*>([0-9]{4})</strong>~', $pickupPage->getContent(), $pickup))->toBe(1);

    foreach ([$item, $pendingItem] as $hiddenItem) {
        $report = ItemReport::create([
            'item_id' => $hiddenItem->id,
            'reporter_id' => $anotherRequester->id,
            'item_title' => $hiddenItem->title,
            'reason' => 'unsafe',
        ]);

        $this->actingAs($admin)->put(route('admin.reports.update', $report), ['action' => 'hide'])
            ->assertRedirect(route('admin.index'))->assertSessionHasNoErrors();
    }

    $this->actingAs($anotherRequester)->get('/dashboard')->assertOk()->assertDontSeeText($item->title);
    $this->post($reservation[1].'/cancel', ['reason' => 'other'])->assertForbidden();

    $dashboard = $this->actingAs($requester)->get('/dashboard')->assertOk()
        ->assertSeeText($item->title)->assertSeeText('Hidden by moderation')->assertSeeText('Cancel reservation')
        ->assertDontSeeText('Pickup PIN')->assertDontSee('wa.me/')->assertDontSeeText('6281212345678')
        ->assertDontSeeText('Private Test Pickup Spot')->assertDontSeeText($message)
        ->assertDontSee('href="'.$itemUrl.'"', false);

    expect(preg_match('~action="([^"]+/requests/\d+)/withdraw"~', $dashboard->getContent(), $pending))->toBe(1);
    $this->get($itemUrl)->assertNotFound();
    $this->post($reservation[1].'/remind')->assertForbidden();
    $this->post($pending[1].'/withdraw')->assertRedirect('/dashboard')->assertSessionHas('status', 'Request withdrawn.');

    $dashboard = $this->actingAs($owner)->get('/dashboard')->assertOk()
        ->assertSeeText($item->title)->assertSeeText('Cancel reservation')->assertSeeText('Reject')
        ->assertDontSeeText('Accept request')->assertDontSeeText('Confirm handover')->assertDontSeeText($message);
    expect(preg_match('~action="([^"]+/requests/\d+)/reject"~', $dashboard->getContent(), $remaining))->toBe(1);
    $this->post($remaining[1].'/accept')->assertForbidden();
    $this->post($reservation[1].'/verify', ['pickup_pin' => $pickup[1]])->assertForbidden();
    $this->post($remaining[1].'/reject')->assertRedirect('/dashboard')->assertSessionHas('status', 'Request rejected.');

    $this->from('/profile')->put('/profile', [
        'name' => $owner->name, 'faculty_id' => $owner->faculty_id, 'major' => $owner->major, 'whatsapp' => '',
    ])->assertRedirect('/profile/edit')->assertSessionHasNoErrors();

    $this->actingAs($requester)->post($reservation[1].'/cancel', ['reason' => 'other'])
        ->assertRedirect('/dashboard')->assertSessionHas('status', 'Reservation cancelled.');
    $this->get('/dashboard')->assertOk()->assertDontSeeText('Cancel reservation');
    $this->get($itemUrl)->assertNotFound();
    $this->get('/notifications')->assertOk()->assertSeeText('Reservation cancelled');
    $this->actingAs($owner)->get('/notifications')->assertOk()->assertSeeText('Reservation cancelled');
});
