<?php

use App\Models\Address;

it('seeds addresses json without losing utf8 dhivehi characters', function () {
    if (config('database.default') !== 'pgsql') {
        $this->markTestSkipped('Address seeder requires PostgreSQL for GIN indexes');
    }

    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\AddressSeeder']);

    $address = Address::first();

    expect($address)->not->toBeNull();
    expect($address->name)->toBe('Sample Building');
    expect($address->name_dv)->toBe('ސާންޕަލް ބިލްޑިންގ');
    expect(mb_detect_encoding($address->name_dv, 'UTF-8', true))->toBe('UTF-8');
});
