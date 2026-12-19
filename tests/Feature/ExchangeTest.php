<?php

use App\Models\Item;
use App\Models\User;

it('shows the signed-in student their Eco Points and items', function () {
    $mine = Item::factory()->create();
    $other = Item::factory()->create();

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->actingAs($mine->owner)->get('/dashboard')->assertOk()
        ->assertSeeText('0 Eco Points')->assertSeeText('My Items')
        ->assertSeeText($mine->title)->assertDontSeeText($other->title);
});

beforeEach(function () {
    $this->owner = User::factory()->create(['whatsapp' => '6283123456789']);
    $this->item = Item::factory()->for($this->owner, 'owner')->create(['reported_weight' => 9]);
    $this->student = User::factory()->create();
    $this->other = User::factory()->create();
    $this->url = route('items.show', $this->item);
    $this->message = ['message' => 'I plan to build a library model.'];
});

it('delivers requests privately and keeps the whole item fixed for pending requests', function () {
    $this->post($this->url.'/requests', $this->message)->assertRedirect(route('login'));
    $this->actingAs($this->owner)->post($this->url.'/requests', $this->message)->assertForbidden();
    $this->actingAs($this->student)->get($this->url)->assertSeeText('Request this item');
    $this->post($this->url.'/requests', ['message' => str_repeat('a', 9)])->assertSessionHasErrors('message');
    $this->post($this->url.'/requests', ['message' => str_repeat('b', 501)])->assertSessionHasErrors('message');
    $this->post($this->url.'/requests', $this->message + ['quantity' => 1])->assertSessionHasErrors('quantity');
    $this->post($this->url.'/requests', $this->message)->assertRedirect($this->url);
    $this->post($this->url.'/requests', $this->message)->assertForbidden();
    $this->get('/dashboard')->assertSeeText('My Requests')->assertSeeText('Pending');
    $this->actingAs($this->other)->get($this->url)->assertDontSeeText($this->message['message']);
    $this->get('/notifications')->assertDontSeeText($this->item->title);
    $this->actingAs($this->owner)->get('/notifications')->assertSeeText('New request')->assertSeeText($this->item->title);
    $this->get('/dashboard')->assertSeeText('Incoming Requests')->assertSeeText($this->message['message']);
    $this->get($this->url.'/edit')->assertForbidden();
    $this->delete($this->url)->assertForbidden();
});

function requestItemAs(User $user, string $message = 'Model for a campus studio project'): string
{
    $test = test()->actingAs($user);
    $test->post($test->url.'/requests', compact('message'))->assertRedirect($test->url);
    $page = $test->get($test->url)->assertOk();
    preg_match('~action="([^"]+/requests/\d+)/withdraw"~', $page->getContent(), $matches);

    return $matches[1];
}

it('lets the requester withdraw or the owner reject one pending request at a time', function () {
    $first = requestItemAs($this->student, str_repeat('a', 10));
    $second = requestItemAs($this->other, str_repeat('b', 500));

    $this->post($first.'/withdraw')->assertForbidden();
    $this->post($first.'/reject')->assertForbidden();
    $this->actingAs($this->owner)->post($first.'/reject')->assertRedirect();
    $this->get($this->url.'/edit')->assertForbidden();
    $this->actingAs($this->student)->get('/notifications')->assertSeeText('Request rejected');
    $this->get('/dashboard')->assertSeeText('Rejected');
    $this->actingAs($this->other)->post($second.'/withdraw')->assertRedirect();
    $this->get('/dashboard')->assertSeeText('Withdrawn');
    $this->actingAs($this->owner)->get($this->url.'/edit')->assertOk();
});

function reserveItem(): array
{
    $url = requestItemAs(test()->student);
    test()->actingAs(test()->owner)->post($url.'/accept')->assertRedirect();
    $page = test()->actingAs(test()->student)->get(test()->url)->assertOk();
    preg_match('~Pickup PIN</span>\s*<strong[^>]*>([0-9]{4})</strong>~', $page->getContent(), $matches);

    return [$url, $matches[1]];
}

it('accepts one requester, rejects competitors and keeps pickup details private', function () {
    $other = requestItemAs($this->other);
    $this->post($other.'/accept')->assertForbidden();
    [$winner, $pin] = reserveItem();
    $this->get('/notifications')->assertSeeText('Request accepted');
    $this->get('/dashboard')->assertSeeText('Awaiting Handover')->assertSeeText($pin)
        ->assertSee('https://wa.me/6283123456789?text=')->assertSeeText('6283123456789');

    $this->actingAs($this->owner)->post($other.'/accept')->assertForbidden();
    $this->post($winner.'/accept')->assertForbidden();
    $this->get('/dashboard')->assertSeeText('Awaiting Handover')->assertSeeText('Rejected')->assertDontSee('>'.$pin.'<', false);
    $this->get($this->url.'/edit')->assertForbidden();
    $this->actingAs($this->other)->get('/notifications')->assertSeeText('Request rejected');
    $this->get($this->url)->assertSeeText('Reserved')->assertDontSee('6283123456789')->assertDontSee('>'.$pin.'<', false);
    $this->post($this->url.'/requests', $this->message)->assertForbidden();
});

it('requires a private cancellation reason and reserves afresh only before the deadline passes', function () {
    $this->item->update(['available_until' => today()]);
    [$first, $pin] = reserveItem();
    $reason = ['reason' => 'scheduling_conflict'];

    $this->actingAs($this->other)->post($first.'/cancel', $reason)->assertForbidden();
    $this->actingAs($this->student)->post($first.'/cancel', ['reason' => 'arbitrary'])->assertSessionHasErrors('reason');
    $this->post($first.'/cancel', $reason)->assertRedirect();
    $this->get('/dashboard')->assertSeeText('Cancelled')->assertDontSee('6283123456789')->assertDontSee('>'.$pin.'<', false)
        ->assertSeeText('0 Eco Points')->assertSeeText('Scheduling conflict');
    $this->get('/notifications')->assertSeeText('Reservation cancelled');
    $this->actingAs($this->other)->get($this->url)->assertSeeText('Available')->assertDontSeeText('Scheduling conflict');
    $this->actingAs($this->owner)->get('/notifications')->assertSeeText('Reservation cancelled');
    $this->get('/dashboard')->assertSeeText('Scheduling conflict');
    [$second, $newPin] = reserveItem();
    expect($newPin)->not->toBe($pin);
    $this->travel(1)->day();
    $this->get($this->url)->assertSeeText('Awaiting Handover')->assertSeeText($newPin);
    $this->actingAs($this->owner)->post($second.'/cancel', $reason)->assertRedirect();
    $this->get($this->url)->assertSeeText('Expired');
    $this->actingAs($this->student)->post($this->url.'/requests', $this->message)->assertForbidden();
});

it('shares a 24 hour reminder limit across the two participants', function () {
    [$reservation] = reserveItem();
    $this->actingAs($this->other)->post($reservation.'/remind')->assertForbidden();
    $this->actingAs($this->owner)->post($reservation.'/remind')->assertRedirect();
    $this->post($reservation.'/remind')->assertSessionHasErrors('reminder');
    $this->travel(1439)->minutes();
    $this->actingAs($this->student)->get('/notifications')->assertSeeText('Handover reminder');
    $this->post($reservation.'/remind')->assertSessionHasErrors('reminder');
    $this->travel(1)->minute();
    $this->post($reservation.'/remind')->assertRedirect()->assertSessionDoesntHaveErrors();
    $this->actingAs($this->owner)->get('/notifications')->assertSeeText('Handover reminder');
    $this->get('/dashboard')->assertSeeText('Awaiting Handover')->assertSeeText('0 Eco Points');
});

it('completes pickup only with the active PIN and credits the two participants once', function () {
    $this->item->update(['available_until' => today()]);
    [$first, $cancelledPin] = reserveItem();
    $this->post($first.'/cancel', ['reason' => 'scheduling_conflict'])->assertRedirect();
    [$reservation, $pin] = reserveItem();
    $this->travel(1)->day();

    $this->post($reservation.'/verify', ['pickup_pin' => $pin])->assertForbidden();
    $this->actingAs($this->other)->post($reservation.'/verify', ['pickup_pin' => $pin])->assertForbidden();
    $this->actingAs($this->owner)->get($this->url)->assertSeeText('Confirm handover')
        ->assertDontSee('Pickup PIN</span>', false);
    $this->post($first.'/verify', ['pickup_pin' => $cancelledPin])->assertForbidden();
    $this->post($reservation.'/verify', ['pickup_pin' => $cancelledPin])->assertSessionHasErrors('pickup_pin');
    $this->get('/dashboard')->assertSeeText('Awaiting Handover')->assertSeeText('0 Eco Points');

    $this->post($reservation.'/verify', ['pickup_pin' => $pin])->assertRedirect($this->url);
    $this->post($reservation.'/verify', ['pickup_pin' => $pin])->assertForbidden();
    $this->post($reservation.'/remind')->assertForbidden();
    $this->get('/dashboard')->assertSeeText('15 Eco Points')->assertSeeText('Completed')
        ->assertDontSeeText('Awaiting Handover');
    expect(substr_count($this->get('/notifications')->getContent(), 'Handover completed'))->toBe(1);

    $this->actingAs($this->student)->get('/dashboard')->assertSeeText('3 Eco Points')
        ->assertSeeText('Completed')->assertDontSee('6283123456789')->assertDontSee('Pickup PIN</span>', false);
    expect(substr_count($this->get('/notifications')->getContent(), 'Handover completed'))->toBe(1);
    $this->actingAs($this->other)->get($this->url)->assertSeeText('Given');
});

it('temporarily limits repeated guesses without consuming a valid pickup PIN', function () {
    [$reservation, $pin] = reserveItem();
    $wrongPin = $pin === '0000' ? '0001' : '0000';

    $this->actingAs($this->owner);
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post($reservation.'/verify', ['pickup_pin' => $wrongPin])->assertSessionHasErrors('pickup_pin');
    }
    $this->post($reservation.'/verify', ['pickup_pin' => $pin])->assertStatus(429);
    $this->get('/dashboard')->assertSeeText('Awaiting Handover')->assertSeeText('0 Eco Points');

    $this->travel(10)->minutes();
    $this->post($reservation.'/verify', ['pickup_pin' => $pin])->assertRedirect($this->url);
    $this->get('/dashboard')->assertSeeText('15 Eco Points');
});

it('retains the owner’s contact while an item or request is active', function () {
    $profile = $this->owner->only('name', 'faculty_id', 'major') + ['whatsapp' => null];

    $this->actingAs($this->owner)->put('/profile', $profile)->assertSessionHasErrors('whatsapp');
    [$reservation, $pin] = reserveItem();
    $this->actingAs($this->owner)->put('/profile', $profile)->assertSessionHasErrors('whatsapp');
    $this->actingAs($this->student)->get($this->url)->assertSee('https://wa.me/6283123456789');

    $this->actingAs($this->owner)->post($reservation.'/verify', ['pickup_pin' => $pin])->assertRedirect($this->url);
    $this->get($this->url);
    $this->put('/profile', $profile)->assertRedirect('/profile/edit')->assertSessionHasNoErrors();
    $this->post('/logout')->assertRedirect();
    $this->post('/login', ['email' => $this->owner->email, 'password' => 'password'])->assertRedirect();
    $this->get('/profile/edit')->assertDontSee('6283123456789');
});

it('shows each student their unread notifications and lets them mark their inbox as read', function () {
    requestItemAs($this->student);
    $this->get('/dashboard')->assertDontSee('Notifications, 1 unread');
    $this->post('/notifications/read')->assertRedirect('/notifications');

    $this->actingAs($this->owner)->get('/dashboard')->assertSee('Notifications, 1 unread');
    $this->get('/notifications')->assertSeeText('New request')->assertSeeText('Mark all as read');
    $this->post('/notifications/read')->assertRedirect('/notifications');
    $this->get('/notifications')->assertSeeText('New request')
        ->assertDontSeeText('Mark all as read')->assertDontSee('Notifications, 1 unread');
});

it('shows active requests on the item page only to the owner and each requester', function () {
    requestItemAs($this->student, 'Student message for a studio model');
    requestItemAs($this->other, 'Other message for a pavilion model');
    $third = User::factory()->create();

    $this->actingAs($this->owner)->get($this->url)
        ->assertSeeText('Student message for a studio model')->assertSeeText('Other message for a pavilion model');
    $this->actingAs($this->student)->get($this->url)
        ->assertSeeText('Student message for a studio model')->assertDontSeeText('Other message for a pavilion model');
    $this->actingAs($third)->get($this->url)
        ->assertDontSeeText('Student message for a studio model')->assertDontSeeText('Other message for a pavilion model');
    auth()->logout();
    $this->get($this->url)->assertOk()
        ->assertDontSeeText('Student message for a studio model')->assertSeeText('Sign in to request');
});
