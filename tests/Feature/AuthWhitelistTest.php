<?php

use App\Models\AuthorizedUser;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

it('rejects non-whitelisted google emails', function () {
    $socialiteUser = new SocialiteUser();
    $socialiteUser->map([
        'id' => '123456',
        'name' => 'Unauthorized User',
        'email' => 'unauthorized@example.com',
        'avatar' => 'https://example.com/avatar.jpg',
    ]);
    $socialiteUser->token = 'fake-token';

    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn(
            new class ($socialiteUser) {
                public function __construct(private SocialiteUser $user) {}
                public function user(): SocialiteUser { return $this->user; }
            }
        );

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('unauthorized'));
    $this->assertGuest();
});

it('allows whitelisted google emails and assigns role', function () {
    AuthorizedUser::create([
        'email' => 'admin@example.com',
        'role' => 'admin',
    ]);

    $socialiteUser = new SocialiteUser();
    $socialiteUser->map([
        'id' => '789012',
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'avatar' => 'https://example.com/avatar.jpg',
    ]);
    $socialiteUser->token = 'fake-token';

    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn(
            new class ($socialiteUser) {
                public function __construct(private SocialiteUser $user) {}
                public function user(): SocialiteUser { return $this->user; }
            }
        );

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect('/');
    $this->assertAuthenticated();

    $user = User::where('email', 'admin@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('admin');
});

it('blocks authenticated non-whitelisted users via middleware', function () {
    $user = User::factory()->create([
        'email' => 'notwhitelisted@example.com',
        'role' => 'viewer',
    ]);

    $response = $this->actingAs($user)->get('/');

    $response->assertStatus(403);
});
