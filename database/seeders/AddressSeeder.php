<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Island;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/addresses.json');

        if (!file_exists($path)) {
            $this->command->error('addresses.json not found at: ' . $path);
            return;
        }

        $json = file_get_contents($path);
        $addresses = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($addresses)) {
            $this->command->error('Invalid JSON structure in addresses.json');
            return;
        }

        $this->command->info('Seeding ' . count($addresses) . ' addresses...');

        // Build a lookup for district names → IDs
        $districtLookup = District::pluck('id', 'name')->all();

        // All addresses.json entries are Malé
        $maleIslandId = Island::where('name', 'Male')->value('id');

        DB::transaction(function () use ($addresses, $districtLookup, $maleIslandId) {
            $chunks = array_chunk($addresses, 500);

            foreach ($chunks as $index => $chunk) {
                $records = [];

                foreach ($chunk as $address) {
                    $districtName = $address['district'] ?? null;

                    $records[] = [
                        'id' => Str::uuid()->toString(),
                        'name' => mb_convert_encoding($address['name'] ?? '', 'UTF-8', 'UTF-8'),
                        'name_dv' => mb_convert_encoding($address['name_dv'] ?? '', 'UTF-8', 'UTF-8'),
                        'postalcode' => $address['postalcode'] ?? null,
                        'district_id' => $districtName ? ($districtLookup[$districtName] ?? null) : null,
                        'lat' => $address['lat'] ?? null,
                        'lng' => $address['lng'] ?? null,
                        'road' => $address['road'] ?? null,
                        'road_dv' => mb_convert_encoding($address['road_dv'] ?? '', 'UTF-8', 'UTF-8'),
                        'island_id' => $maleIslandId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                DB::table('addresses')->insert($records);
                $this->command->info('Chunk ' . ($index + 1) . '/' . count(array_chunk($addresses, 500)) . ' inserted.');
            }
        });

        $this->command->info('Address seeding complete.');
    }
}
