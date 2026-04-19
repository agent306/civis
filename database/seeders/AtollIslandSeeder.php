<?php

namespace Database\Seeders;

use App\Models\Atoll;
use App\Models\Island;
use Illuminate\Database\Seeder;

class AtollIslandSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/atolls_islands.json');

        if (!file_exists($path)) {
            $this->command->error('atolls_islands.json not found at: ' . $path);
            return;
        }

        $json = file_get_contents($path);
        $atolls = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $atollCount = 0;
        $islandCount = 0;

        foreach ($atolls as $atollData) {
            $atoll = Atoll::firstOrCreate(
                ['code' => $atollData['code']],
                [
                    'name' => $atollData['name'],
                    'name_dv' => $atollData['name_dv'],
                ],
            );
            $atollCount++;

            foreach ($atollData['islands'] as $islandName) {
                Island::firstOrCreate(
                    ['atoll_id' => $atoll->id, 'name' => $islandName],
                );
                $islandCount++;
            }
        }

        $this->command->info("Seeded {$atollCount} atolls and {$islandCount} islands.");
    }
}
