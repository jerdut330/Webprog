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

it('emails a one-use password reset link that lets a student sign in with the new password', function () {
    Notification::fake();
    $student = User::factory()->create();

    $this->get('/login')->assertSee('Forgot your password?');
    $this->get('/password/reset')->assertOk();
    $this->post('/password/email', ['email' => $student->email])->assertSessionHasNoErrors();

    $email = Notification::sent($student, ResetPassword::class)->sole()->toMail($student);
    $this->get($email->actionUrl)->assertOk()->assertSee($student->email);

    $form = [
        'token' => basename(parse_url($email->actionUrl, PHP_URL_PATH)),
        'email' => $student->email,
        'password' => 'updated-pass',
        'password_confirmation' => 'updated-pass',
    ];
    $this->post('/password/reset', $form)->assertSessionHasNoErrors()->assertRedirect();
    $this->post('/logout');
    $this->post('/password/reset', $form)->assertSessionHasErrors('email');
    $this->post('/login', ['email' => $student->email, 'password' => 'updated-pass']);
    $this->get('/profile/edit')->assertOk()->assertSee($student->name);
});

it('lets a student publish and remove an avatar without accepting unsafe or oversized uploads', function () {
    Storage::fake('public');
    $student = User::factory()->create();
    $profile = $student->only('name', 'faculty_id', 'major');
    $this->actingAs($student);

    $this->patch('/profile', $profile + ['avatar' => UploadedFile::fake()->create('image.txt', 1, 'text/plain')])
        ->assertSessionHasErrors('avatar');
    $this->patch('/profile', $profile + ['avatar' => UploadedFile::fake()->create('image.png', 2049, 'image/png')])
        ->assertSessionHasErrors('avatar');

    $image = UploadedFile::fake()->createWithContent('image.png', base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='
    ));
    $this->patch('/profile', $profile + ['avatar' => $image])->assertSessionHasNoErrors();
    $this->get('/students/'.$student->id)->assertSee('/storage/avatars/');
    $this->patch('/profile', $profile + ['remove_avatar' => '1'])->assertSessionHasNoErrors();
    $this->get('/students/'.$student->id)->assertDontSee('/storage/avatars/');
});

it('denies blocked students both new logins and participation through existing sessions', function () {
    $student = User::factory()->create(['is_blocked' => true]);

    $this->post('/login', ['email' => $student->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->actingAs($student)->patch('/profile', $student->only('name', 'faculty_id', 'major'))
        ->assertForbidden();
    $this->get('/profile/edit')->assertRedirect('/login');
});
