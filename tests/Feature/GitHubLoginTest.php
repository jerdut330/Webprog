<?php

use App\Models\Faculty;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GitHubUser;

function fakeGitHub(array $data): void
{
    $github = (new GitHubUser)->map($data + ['nickname' => 'octo', 'avatar' => null]);
    Socialite::shouldReceive('driver->user')->andReturn($github);
}

beforeEach(function () {
    config(['services.github.client_id' => 'test-client', 'services.github.client_secret' => 'secret']);
});

it('shows the GitHub button only when GitHub is configured', function () {
    $this->get('/login')->assertSee('Continue with GitHub');

    config(['services.github.client_id' => null]);
    $this->get('/login')->assertDontSee('Continue with GitHub');
    $this->get('/auth/github/redirect')->assertRedirect('/login')->assertSessionHasErrors('github');
});

it('sends the student to GitHub to sign in', function () {
    $this->get('/auth/github/redirect')
        ->assertRedirectContains('https://github.com/login/oauth/authorize');
});

it('signs in a returning GitHub student', function () {
    $student = User::factory()->create(['github_id' => '42']);
    fakeGitHub(['id' => 42, 'name' => 'Octo Cat', 'email' => 'someone-else@example.org']);

    $this->get('/auth/github/callback')->assertRedirect('/');

    $this->assertAuthenticatedAs($student);
});

it('links GitHub to an existing account with the same email', function () {
    $student = User::factory()->create(['email' => 'rafi@example.org']);
    fakeGitHub(['id' => 7, 'name' => 'Rafi', 'email' => 'rafi@example.org']);

    $this->get('/auth/github/callback');

    $this->assertAuthenticatedAs($student);
    expect($student->fresh()->github_id)->toBe('7');
});

it('asks a new GitHub student for their faculty and major before creating the account', function () {
    $faculty = Faculty::factory()->create(['name' => 'School of Design']);
    fakeGitHub(['id' => 99, 'name' => 'Nadia Putri', 'email' => 'nadia@example.org']);

    $this->get('/auth/github/callback')->assertRedirect('/auth/github/complete');
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);

    $this->get('/auth/github/complete')->assertOk()
        ->assertSee('Finish signing up')->assertSee('Nadia Putri')->assertSee('nadia@example.org');

    $this->post('/auth/github/complete', [
        'name' => 'Nadia Putri',
        'faculty_id' => $faculty->id,
        'major' => 'Interior Design',
        'email' => 'nadia@example.org',
    ])->assertSessionHasNoErrors()->assertRedirect('/profile/edit');

    $user = User::firstWhere('email', 'nadia@example.org');
    expect($user->github_id)->toBe('99')->and($user->password)->toBeNull();
    $this->assertAuthenticatedAs($user);
    expect(session('github_signup'))->toBeNull();
});

it('does not sign in blocked accounts through GitHub', function () {
    User::factory()->create(['github_id' => '5', 'is_blocked' => true]);
    fakeGitHub(['id' => 5, 'name' => 'Blocked', 'email' => 'blocked@example.org']);

    $this->get('/auth/github/callback')->assertRedirect('/login')->assertSessionHasErrors('github');
    $this->assertGuest();
});

it('returns to the sign-in page when GitHub sign-in fails', function () {
    Socialite::shouldReceive('driver->user')->andThrow(new Exception('denied'));

    $this->get('/auth/github/callback')->assertRedirect('/login')->assertSessionHasErrors('github');
});

it('needs a GitHub sign-in before the finish signing up page', function () {
    $this->get('/auth/github/complete')->assertRedirect('/login');
});
