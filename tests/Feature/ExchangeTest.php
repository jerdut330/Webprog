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
