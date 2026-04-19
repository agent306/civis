<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Voter;
use App\Models\VoterInteraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FieldOperativeController extends Controller
{
    public function index(Request $request): Response
    {
        $addresses = Address::query()
            ->with(['district', 'island'])
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get();

        return Inertia::render('Field/Index', [
            'addresses' => $addresses,
        ]);
    }

    public function buildingVoters(Address $address): JsonResponse
    {
        $voters = Voter::query()
            ->where('house', $address->name)
            ->with(['party', 'island.atoll', 'voterBox'])
            ->withCount('interactions')
            ->get();

        return response()->json([
            'address' => $address,
            'voters' => $voters,
            'total_count' => $voters->count(),
        ]);
    }

    public function voterInteraction(Request $request, string $voterId): JsonResponse
    {
        $request->validate([
            'voting_preference' => ['nullable', 'string', 'max:1000'],
            'needs' => ['nullable', 'string', 'max:1000'],
            'other_details' => ['nullable', 'string', 'max:1000'],
        ]);

        $interaction = VoterInteraction::updateOrCreate(
            [
                'voter_id' => $voterId,
                'user_id' => $request->user()->id,
            ],
            [
                'voting_preference' => $request->input('voting_preference'),
                'needs' => $request->input('needs'),
                'other_details' => $request->input('other_details'),
            ]
        );

        return response()->json(['interaction' => $interaction]);
    }

    public function getInteraction(Request $request, string $voterId): JsonResponse
    {
        $interaction = VoterInteraction::where('voter_id', $voterId)
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json(['interaction' => $interaction]);
    }
}
