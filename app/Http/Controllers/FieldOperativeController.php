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
        return Inertia::render('Field/Index');
    }

    public function nearbyAddresses(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:50', 'max:5000'],
        ]);

        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');
        $radius = (float) $request->input('radius', 500);

        $addresses = Address::query()
            ->with(['district', 'island'])
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->selectRaw('*, (
                6371000 * acos(
                    cos(radians(?)) * cos(radians(lat)) *
                    cos(radians(lng) - radians(?)) +
                    sin(radians(?)) * sin(radians(lat))
                )
            ) AS distance', [$lat, $lng, $lat])
            ->havingRaw('distance <= ?', [$radius])
            ->orderBy('distance')
            ->limit(100)
            ->get();

        return response()->json([
            'addresses' => $addresses,
            'center' => ['lat' => $lat, 'lng' => $lng],
            'radius' => $radius,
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
