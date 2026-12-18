<?php

it('shows the site in English with no language switch', function () {
    $this->get('/')->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('Browse materials')
        ->assertDontSee('/language/', false);

    $this->get('/language/id')->assertNotFound();
});

it('lets guests reach sign in through the Join Offcut page', function () {
    $this->get('/')->assertOk()
        ->assertSee(route('register'), false)
        ->assertDontSee('href="'.route('login').'"', false);

    $this->get('/register')->assertOk()
        ->assertSee('class="card border-0 shadow rounded-4"', false)
        ->assertSee('href="'.route('login').'"', false);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->get('/login')->assertOk()->assertSee('class="card border-0 shadow rounded-4"', false);
});

it('uses the full page width and keeps the filter card only as tall as its content', function () {
    $this->get('/items')->assertOk()
        ->assertSee('class="container-fluid offcut-frame offcut-content"', false)
        ->assertSee('align-self-start sticky-lg-top', false)
        ->assertSee('<div class="border-top pt-3 mt-4">', false);
});

it('shows Remade post photos in a Bootstrap carousel with a breadcrumb back to the gallery', function () {
    $this->seed();
    $project = App\Models\RemadePost::first();

    $this->get(route('projects.show', $project))->assertOk()
        ->assertSee('class="breadcrumb mb-4"', false)
        ->assertSee('href="'.route('projects.index').'"', false)
        ->assertSee('carousel-inner', false)
        ->assertSee('Made from these Offcut items');
});

it('welcomes a new student and asks for WhatsApp after sign-up', function () {
    $this->seed();

    $this->post('/register', [
        'name' => 'Nadia Putri', 'faculty_id' => App\Models\Faculty::first()->id, 'major' => 'Architecture',
        'email' => 'nadia@example.org', 'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', 'Welcome to Offcut! Add your WhatsApp number so you can offer materials.');

    $this->assertAuthenticated();
});

it('shows the site layout on the custom 404 page', function () {
    $this->get('/no-such-page')->assertNotFound()
        ->assertSee('Page not found')
        ->assertSee('class="container-fluid offcut-frame offcut-content"', false);
});
