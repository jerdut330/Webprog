<?php

use App\Models\User;

it('shows pages in English until a visitor picks another language', function () {
    $this->get('/')->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('Browse materials');
});

it('remembers Indonesian in the session after the language switch', function () {
    $this->from('/leaderboard')->get('/language/id')
        ->assertRedirect('/leaderboard')
        ->assertSessionHas('locale', 'id');

    $this->get('/')->assertOk()
        ->assertSee('<html lang="id">', false)
        ->assertSee('Jelajahi bahan')
        ->assertDontSee('Browse materials');

    $this->get('/language/en');
    $this->get('/')->assertSee('Browse materials');
});

it('only accepts the languages Offcut offers', function () {
    $this->get('/language/fr')->assertNotFound();
});

it('shows validation errors in Indonesian', function () {
    $this->get('/language/id');

    $this->post('/register', [])->assertSessionHasErrors([
        'name' => 'Nama wajib diisi.',
        'faculty_id' => 'Fakultas wajib diisi.',
    ]);
});

it('keeps the chosen language after signing out', function () {
    $this->actingAs(User::factory()->create())->get('/language/id');

    $this->post('/logout')->assertRedirect();

    $this->get('/')->assertSee('Jelajahi bahan');
});
