<?php

use App\Enums\RequestStatus;
use App\Models\Item;
use App\Models\User;

function dashboardRequest(Item $item, User $requester, RequestStatus $status, string $message): void
{
    $exchange = $item->requests()->make(['requester_id' => $requester->id, 'message' => $message]);
    $exchange->status = $status;
    $exchange->save();
}

it('filters incoming requests and my requests by status', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $mine = Item::factory()->for($me, 'owner')->create(['title' => 'My plywood']);
    $theirs = Item::factory()->for($other, 'owner')->create(['title' => 'Their acrylic']);

    dashboardRequest($mine, $other, RequestStatus::Pending, 'Pending incoming note');
    dashboardRequest(Item::factory()->for($me, 'owner')->create(), User::factory()->create(), RequestStatus::Rejected, 'Rejected incoming note');
    dashboardRequest($theirs, $me, RequestStatus::Pending, 'Pending outgoing note');

    $this->actingAs($me)->get('/dashboard')->assertOk()
        ->assertSee('Pending incoming note')->assertSee('Rejected incoming note')->assertSee('Pending outgoing note')
        ->assertSee('href="'.route('dashboard', ['incoming' => 'rejected']).'#incoming"', false);

    $this->actingAs($me)->get('/dashboard?incoming=rejected')->assertOk()
        ->assertSee('Rejected incoming note')
        ->assertDontSee('Pending incoming note')
        ->assertSee('Pending outgoing note');

    $this->actingAs($me)->get('/dashboard?outgoing=completed')->assertOk()
        ->assertSee('Pending incoming note')
        ->assertDontSee('Pending outgoing note')
        ->assertSee('No requests in this status.');
});

it('rejects an unknown status filter', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard?incoming=nonsense')
        ->assertSessionHasErrors('incoming');
});
