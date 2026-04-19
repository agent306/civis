<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Island;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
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

        // All addresses.json districts belong to Malé island
        $male = Island::where('name', 'Male')->first();

        $unique = [];
        foreach ($addresses as $address) {
            $name = $address['district'] ?? null;
            if ($name && !isset($unique[$name])) {
                $unique[$name] = $address['district_dv'] ?? null;
            }
        }

        foreach ($unique as $name => $nameDv) {
            District::firstOrCreate(
                ['name' => $name, 'island_id' => $male?->id],
                ['name_dv' => $nameDv],
            );
        }

        $this->command->info('Seeded ' . count($unique) . ' districts.');
    }
}
