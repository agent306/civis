<?php

use App\Models\AuthorizedUser;
use App\Models\User;
use App\Models\UserOperationalRole;
use App\Models\Voter;
use App\Models\VoterAttendance;
use App\Models\VoterBox;
use App\Models\Island;
use App\Models\Atoll;
use App\Models\Party;

function createAuthorizedUser(string $email = 'agent@civis.test', string $role = 'staff'): User
{
    AuthorizedUser::create(['email' => $email, 'role' => $role]);

    return User::factory()->create([
        'email' => $email,
        'role' => $role,
    ]);
}

function createVoterBox(): VoterBox
{
    $atoll = Atoll::create(['name' => 'Kaafu', 'code' => 'K']);
    $island = Island::create(['atoll_id' => $atoll->id, 'name' => 'Male']);

    return VoterBox::create([
        'island_id' => $island->id,
        'consit' => 'Male-1',
        'box_name' => 'Box A1',
    ]);
}

it('allows a user to switch to an assigned operational role', function () {
    $user = createAuthorizedUser();
    UserOperationalRole::create([
        'user_id' => $user->id,
        'role' => UserOperationalRole::DOOR_TO_DOOR,
    ]);
    UserOperationalRole::create([
        'user_id' => $user->id,
        'role' => UserOperationalRole::CALL_CENTER,
    ]);

    $response = $this->actingAs($user)->post('/role/switch', [
        'role' => UserOperationalRole::CALL_CENTER,
    ]);

    $response->assertRedirect('/callcenter');
    expect(session('active_operational_role'))->toBe('call_center');
});

it('rejects switching to an unassigned operational role', function () {
    $user = createAuthorizedUser();
    UserOperationalRole::create([
        'user_id' => $user->id,
        'role' => UserOperationalRole::DOOR_TO_DOOR,
    ]);

    $response = $this->actingAs($user)->post('/role/switch', [
        'role' => UserOperationalRole::VOTING_DAY_OBSERVER,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('error');
});

it('rejects switching to an invalid role name', function () {
    $user = createAuthorizedUser();

    $response = $this->actingAs($user)->post('/role/switch', [
        'role' => 'invalid_role',
    ]);

    $response->assertSessionHasErrors('role');
});

it('marks a voter as voted and reflects in tally', function () {
    $user = createAuthorizedUser();
    $box = createVoterBox();

    UserOperationalRole::create([
        'user_id' => $user->id,
        'role' => UserOperationalRole::VOTING_DAY_OBSERVER,
        'assigned_box_id' => $box->id,
    ]);

    $voter = Voter::create([
        'voter_id' => 'V001',
        'name' => 'Ahmed Mohamed',
        'gender' => 'M',
        'voter_box_id' => $box->id,
    ]);

    // Mark as voted
    $response = $this->actingAs($user)->postJson('/observer/vote/V001', [
        'voter_box_id' => $box->id,
    ]);

    $response->assertOk();
    $response->assertJson(['status' => 'marked', 'voter_id' => 'V001']);

    // Check tally
    $tallyResponse = $this->actingAs($user)->getJson("/observer/tally/{$box->id}");
    $tallyResponse->assertOk();
    $tallyResponse->assertJson([
        'total_assigned' => 1,
        'total_voted' => 1,
    ]);
});

it('toggles voted status off when marked again', function () {
    $user = createAuthorizedUser();
    $box = createVoterBox();

    Voter::create([
        'voter_id' => 'V002',
        'name' => 'Fatima Ali',
        'gender' => 'F',
        'voter_box_id' => $box->id,
    ]);

    // Mark
    $this->actingAs($user)->postJson('/observer/vote/V002', [
        'voter_box_id' => $box->id,
    ]);

    expect(VoterAttendance::where('voter_id', 'V002')->exists())->toBeTrue();

    // Unmark
    $response = $this->actingAs($user)->postJson('/observer/vote/V002', [
        'voter_box_id' => $box->id,
    ]);

    $response->assertJson(['status' => 'unmarked']);
    expect(VoterAttendance::where('voter_id', 'V002')->exists())->toBeFalse();
});

it('syncs attendance across multiple observers', function () {
    $box = createVoterBox();

    $observerA = createAuthorizedUser('observer_a@civis.test', 'staff');
    $observerB = createAuthorizedUser('observer_b@civis.test', 'staff');

    UserOperationalRole::create([
        'user_id' => $observerA->id,
        'role' => UserOperationalRole::VOTING_DAY_OBSERVER,
        'assigned_box_id' => $box->id,
    ]);
    UserOperationalRole::create([
        'user_id' => $observerB->id,
        'role' => UserOperationalRole::VOTING_DAY_OBSERVER,
        'assigned_box_id' => $box->id,
    ]);

    Voter::create([
        'voter_id' => 'V003',
        'name' => 'Ibrahim Hassan',
        'gender' => 'M',
        'voter_box_id' => $box->id,
    ]);

    // Observer A marks voter
    $this->actingAs($observerA)->postJson('/observer/vote/V003', [
        'voter_box_id' => $box->id,
    ]);

    // Observer B checks tally — should see the mark
    $response = $this->actingAs($observerB)->getJson("/observer/tally/{$box->id}");

    $response->assertOk();
    $response->assertJson([
        'total_voted' => 1,
    ]);
});

it('saves voter interaction data', function () {
    $user = createAuthorizedUser();

    Voter::create([
        'voter_id' => 'V010',
        'name' => 'Aisha Yusuf',
        'gender' => 'F',
    ]);

    $response = $this->actingAs($user)->postJson('/field/interaction/V010', [
        'voting_preference' => 'Supports Party A',
        'needs' => 'Road repair',
        'other_details' => 'Available after 5pm',
    ]);

    $response->assertOk();
    $response->assertJsonPath('interaction.voting_preference', 'Supports Party A');
    $response->assertJsonPath('interaction.needs', 'Road repair');
    $response->assertJsonPath('interaction.other_details', 'Available after 5pm');
});

it('retrieves existing voter interaction', function () {
    $user = createAuthorizedUser();

    Voter::create([
        'voter_id' => 'V011',
        'name' => 'Hassan Ali',
        'gender' => 'M',
    ]);

    // Save first
    $this->actingAs($user)->postJson('/field/interaction/V011', [
        'voting_preference' => 'Undecided',
        'needs' => null,
        'other_details' => null,
    ]);

    // Retrieve
    $response = $this->actingAs($user)->getJson('/field/interaction/V011');

    $response->assertOk();
    $response->assertJsonPath('interaction.voting_preference', 'Undecided');
});
