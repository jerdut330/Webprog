<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;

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
    $item = Item::factory()->create(['title' => 'Misleading plywood bundle']);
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
    $this->patch($reportUrl, ['action' => 'hide'])->assertRedirect('/login');
    $this->actingAs($reporter)->patch($reportUrl, ['action' => 'hide'])->assertForbidden();

    $this->actingAs($admin)->patch($reportUrl, ['action' => 'review'])
        ->assertSessionHasNoErrors()->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('Reviewed');
    $this->get('/items/'.$item->id)->assertOk();
    $this->patch($reportUrl, ['action' => 'hide'])
        ->assertSessionHasNoErrors()->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('Hidden');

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
    $this->patch($blockUrl)->assertForbidden();
    $this->post($reportUrl, ['reason' => 'spam'])->assertSessionHasNoErrors();

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($student->name);
    $this->patch('/admin/users/'.$admin->id)->assertForbidden();
    $this->patch($blockUrl)->assertSessionHasNoErrors()->assertRedirect('/admin/users');
    $this->get('/admin/users')->assertOk()->assertSee('Blocked');

    $this->actingAs($student->fresh())->post($reportUrl, ['reason' => 'spam'])->assertForbidden();
    $this->post('/login', ['email' => $student->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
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
    $this->patch($categoriesUrl.'/'.$unusedCategory->id, ['name' => 'Unauthorized'])->assertForbidden();
    $this->delete($categoriesUrl.'/'.$unusedCategory->id)->assertForbidden();

    $this->actingAs($admin)->get($categoriesUrl.'/create')->assertOk()->assertSee('Add Category');
    $this->post($categoriesUrl, ['name' => 'Metal'])->assertSessionHasNoErrors()->assertRedirect($categoriesUrl);
    $this->post($categoriesUrl, ['name' => 'Metal'])->assertSessionHasErrors('name');
    $this->get($categoriesUrl)->assertOk()->assertSee('Metal')->assertDontSee('Unauthorized');

    $this->get($categoriesUrl.'/'.$usedCategory->id.'/edit')->assertOk()->assertSee('Plastic');
    $this->patch($categoriesUrl.'/'.$usedCategory->id, ['name' => 'Plastics and composites'])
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
