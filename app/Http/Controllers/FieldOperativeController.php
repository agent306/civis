<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Voter;
use App\Models\VoterInteraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        // PostgreSQL does not allow SELECT aliases in HAVING/WHERE.
        // Use a subquery via raw SQL so bindings are unambiguous.
        $nearbyRows = DB::select("
            SELECT id, distance FROM (
                SELECT id, (
                    6371000 * acos(
                        cos(radians(?)) * cos(radians(lat)) *
                        cos(radians(lng) - radians(?)) +
                        sin(radians(?)) * sin(radians(lat))
                    )
                ) AS distance
                FROM addresses
                WHERE lat IS NOT NULL AND lng IS NOT NULL
            ) sub
            WHERE distance <= ?
            ORDER BY distance ASC
            LIMIT 100
        ", [$lat, $lng, $lat, $radius]);

        $distanceMap = collect($nearbyRows)->pluck('distance', 'id');

        $addresses = Address::query()
            ->with(['district', 'island'])
            ->whereIn('id', $distanceMap->keys())
            ->get()
            ->map(function (Address $address) use ($distanceMap): Address {
                $address->distance = $distanceMap[$address->id] ?? null;
                return $address;
            })
            ->sortBy('distance')
            ->values();

        return response()->json([
            'addresses' => $addresses,
            'center' => ['lat' => $lat, 'lng' => $lng],
            'radius' => $radius,
        ]);
    }

    public function searchAddresses(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $q = trim($request->input('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['addresses' => []]);
        }

        $addresses = DB::select("
            SELECT id, name, name_dv, lat, lng, road, road_dv, postalcode
            FROM addresses
            WHERE name % ? OR name_dv % ? OR road % ?
            ORDER BY similarity(name, ?) DESC
            LIMIT 10
        ", [$q, $q, $q, $q]);

        return response()->json(['addresses' => $addresses]);
    }

    public function buildingVoters(Address $address): JsonResponse
    {
        $voters = Voter::query()
            ->where('address_id', $address->id)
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
            'visit_type' => ['nullable', 'string', 'max:50'],
        ]);

        $interaction = VoterInteraction::create([
            'voter_id' => $voterId,
            'user_id' => $request->user()->id,
            'voting_preference' => $request->input('voting_preference'),
            'needs' => $request->input('needs'),
            'other_details' => $request->input('other_details'),
            'visit_type' => $request->input('visit_type', 'door_to_door'),
            'visited_at' => now(),
        ]);

        return response()->json(['interaction' => $interaction]);
    }

    public function getInteraction(Request $request, string $voterId): JsonResponse
    {
        $interactions = VoterInteraction::where('voter_id', $voterId)
            ->where('user_id', $request->user()->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['interactions' => $interactions]);
    }
}
