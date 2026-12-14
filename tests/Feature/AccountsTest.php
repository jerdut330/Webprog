<?php

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

it('lets guests choose their faculty and enter their major on registration', function () {
    Faculty::factory()->create(['name' => 'School of Design']);

    $this->get('/register')->assertOk()
        ->assertSee('School of Design')
        ->assertSee('name="major"', false);
});

it('registers a student with a personal email and no phone number', function () {
    $faculty = Faculty::factory()->create();

    $this->post('/register', [
        'name' => 'Morgan Lee',
        'faculty_id' => $faculty->id,
        'major' => 'Interior Design',
        'email' => 'morgan@example.org',
        'password' => 'private-pass',
        'password_confirmation' => 'private-pass',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->get('/profile/edit')->assertOk()->assertSee('Morgan Lee')->assertSee('Interior Design');
});

it('updates only the signed-in student and keeps both contact fields off the public profile', function () {
    $student = User::factory()->create();
    $other = User::factory()->create();
    $faculty = Faculty::factory()->create(['name' => 'Engineering']);

    $this->actingAs($student)->patch('/profile', [
        'id' => $other->id,
        'name' => 'Gray White',
        'major' => 'Civil Engineering',
        'faculty_id' => $faculty->id,
        'whatsapp' => '+628123456789',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->get('/profile/edit')->assertSee('628123456789');
    $this->get('/students/'.$student->id)->assertOk()
        ->assertSee('Gray White')->assertSee('Civil Engineering')->assertSee('Engineering')
        ->assertDontSee('628123456789')->assertDontSee($student->email);
    $this->get('/students/'.$other->id)->assertSee($other->name)->assertDontSee('Civil Engineering');
});

it('restricts profile edits to signed-in students and allows returning after logout', function () {
    $student = User::factory()->create();

    $this->get('/profile/edit')->assertRedirect('/login');
    $this->patch('/profile', ['name' => 'New Name'])->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertSee('Sign in');
    $this->post('/login', ['email' => $student->email, 'password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->get('/profile/edit')->assertSee($student->name);
    $this->post('/logout')->assertRedirect();
    $this->get('/profile/edit')->assertRedirect('/login');
    $this->get('/students/'.$student->id)->assertOk()->assertSee($student->name);
});
