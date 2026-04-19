<?php

use App\Models\AuthorizedUser;
use App\Models\User;
use App\Models\Voter;
use App\Services\SearchService;

it('returns search results in under 50ms', function () {
    if (config('database.default') !== 'pgsql') {
        $this->markTestSkipped('Trigram search requires PostgreSQL');
    }

    $user = User::factory()->create(['role' => 'admin']);
    AuthorizedUser::create(['email' => $user->email, 'role' => 'admin']);

    Voter::create([
        'voter_id' => 'S001',
        'name' => 'Search Test User',
        'gender' => 'M',
    ]);

    $start = microtime(true);
    $service = new SearchService();
    $results = $service->search('Search Test');
    $elapsed = (microtime(true) - $start) * 1000;

    expect($elapsed)->toBeLessThan(50);
    expect($results['voters'])->not->toBeEmpty();
});
