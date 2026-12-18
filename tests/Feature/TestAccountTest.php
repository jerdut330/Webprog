<?php

use App\Models\User;

it('seeds a demo test account with every Dashboard section filled', function () {
    $this->seed();
    $jeri = User::where('email', 'jeri@offcut.example')->firstOrFail();

    $this->actingAs($jeri)->get('/dashboard')->assertOk()
        ->assertSeeText('White foam board sheets')     // My Items, with incoming requests
        ->assertSeeText('Sinta Wijaya')                // an incoming request
        ->assertSeeText('Balsa model ribs')            // My Requests
        ->assertSeeText('Balsa roof structure study')  // My Remade Posts
        ->assertSeeText('Clear acrylic sample tiles'); // Received Items

    $this->get('/leaderboard')->assertOk()->assertSeeTextInOrder(['Student rankings', 'Jeri Demo', 'Rafi Pratama']);
});
