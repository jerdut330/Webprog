<?php

use App\Models\Faculty;
use App\Models\User;

it('shows refused and blocked actions on the shared layout with an explanation', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/admin')->assertForbidden()
        ->assertSee('Not allowed')
        ->assertSee('Browse'); // navbar from layouts.app

    $this->get('/logout')->assertStatus(405)->assertSee('only accepts a form submission');
});

it('marks the wrong field and shows its message under it', function () {
    Faculty::factory()->create();

    $this->from('/register')->post('/register', ['email' => 'not-an-email'])->assertRedirect('/register');

    $this->get('/register')
        ->assertSee('is-invalid', false)
        ->assertSee('<div class="invalid-feedback">The email field must be a valid email address.</div>', false)
        ->assertSee('<div class="invalid-feedback">The name field is required.</div>', false);
});
