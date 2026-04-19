<?php

use App\Models\Party;
use App\Models\Voter;
use App\Models\StagedConflict;
use App\Services\VoterImporterService;
use Illuminate\Http\UploadedFile;

function createTestCsvUpload(string $csvContent): UploadedFile
{
    $tempFile = tempnam(sys_get_temp_dir(), 'test_import') . '.csv';
    file_put_contents($tempFile, $csvContent);
    return new UploadedFile($tempFile, 'test.csv', 'text/csv', null, true);
}

it('flags data conflicts during xlsx import', function () {
    $party = Party::firstOrCreate(['name' => 'MDP']);
    Voter::create([
        'voter_id' => 'V001',
        'name' => 'Ahmed Ali',
        'gender' => 'M',
        'mobile' => '7771234',
        'party_id' => $party->id,
        'house' => 'Sunrise',
    ]);

    $csv = createTestCsvUpload("voter_id,name,gender,mobile,party,house\nV001,Ahmed Ali,M,7779999,PPM,Sunrise\n");

    $importer = new VoterImporterService();
    $result = $importer->import($csv);

    expect($result['conflicts'])->toBe(1);
    expect($result['created'])->toBe(0);

    $conflicts = StagedConflict::where('voter_id', 'V001')->get();
    expect($conflicts)->toHaveCount(2);

    $mobileConflict = $conflicts->firstWhere('field', 'mobile');
    expect($mobileConflict->current_value)->toBe('7771234');
    expect($mobileConflict->imported_value)->toBe('7779999');

    $partyConflict = $conflicts->firstWhere('field', 'party');
    expect($partyConflict->current_value)->toBe('MDP');
    expect($partyConflict->imported_value)->toBe('PPM');
});

it('creates new voters during import', function () {
    $csv = createTestCsvUpload("voter_id,name,gender,mobile,party,house\nV100,New Voter,F,7770000,JP,Moonlight\n");

    $importer = new VoterImporterService();
    $result = $importer->import($csv);

    expect($result['created'])->toBe(1);

    $voter = Voter::find('V100');
    expect($voter)->not->toBeNull();
    expect($voter->name)->toBe('New Voter');
    expect($voter->party)->not->toBeNull();
    expect($voter->party->name)->toBe('JP');
});

it('skips identical records during import', function () {
    $party = Party::firstOrCreate(['name' => 'MDP']);
    Voter::create([
        'voter_id' => 'V002',
        'name' => 'Fatima Hassan',
        'gender' => 'F',
        'mobile' => '7772222',
        'party_id' => $party->id,
        'house' => 'Coral',
    ]);

    $csv = createTestCsvUpload("voter_id,name,gender,mobile,party,house\nV002,Fatima Hassan,F,7772222,MDP,Coral\n");

    $importer = new VoterImporterService();
    $result = $importer->import($csv);

    expect($result['skipped'])->toBe(1);
    expect($result['conflicts'])->toBe(0);
});
