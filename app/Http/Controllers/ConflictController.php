<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Party;
use App\Models\StagedConflict;
use App\Models\Voter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConflictController extends Controller
{
    public function index(string $batch): Response
    {
        $conflicts = StagedConflict::where('batch_id', $batch)
            ->where('resolved', false)
            ->get()
            ->groupBy('voter_id');

        return Inertia::render('Import/Conflicts', [
            'batch' => $batch,
            'conflicts' => $conflicts,
        ]);
    }

    public function resolve(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'resolutions' => ['required', 'array'],
            'resolutions.*.id' => ['required', 'integer', 'exists:staged_conflicts,id'],
            'resolutions.*.chosen_value' => ['required', 'string'],
        ]);

        foreach ($request->input('resolutions') as $resolution) {
            $conflict = StagedConflict::findOrFail($resolution['id']);
            $voter = Voter::findOrFail($conflict->voter_id);

            // Handle party field — resolve name to FK
            if ($conflict->field === 'party') {
                $party = Party::firstOrCreate(['name' => $resolution['chosen_value']]);
                $voter->update(['party_id' => $party->id]);
            } elseif ($conflict->field === 'address_id') {
                // Chosen value is the address UUID — verify it exists
                $address = Address::findOrFail($resolution['chosen_value']);
                $voter->update(['address_id' => $address->id]);
            } else {
                $voter->update([$conflict->field => $resolution['chosen_value']]);
            }

            $conflict->update([
                'resolved' => true,
                'chosen_value' => $resolution['chosen_value'],
            ]);
        }

        return response()->json(['status' => 'resolved']);
    }
}
