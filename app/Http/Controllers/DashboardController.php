<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\StagedConflict;
use App\Models\Voter;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $totalVoters = Voter::count();
        $totalAddresses = Address::count();

        $genderDistribution = Voter::select('gender', DB::raw('count(*) as count'))
            ->groupBy('gender')
            ->get()
            ->map(fn ($row) => ['gender' => $row->gender, 'count' => $row->count])
            ->toArray();

        $partyDistribution = Voter::select('parties.name', DB::raw('count(*) as count'))
            ->join('parties', 'voters.party_id', '=', 'parties.id')
            ->groupBy('parties.name')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'count' => $row->count])
            ->toArray();

        $ageDistribution = Voter::selectRaw("
                CASE
                    WHEN age BETWEEN 18 AND 25 THEN '18-25'
                    WHEN age BETWEEN 26 AND 35 THEN '26-35'
                    WHEN age BETWEEN 36 AND 45 THEN '36-45'
                    WHEN age BETWEEN 46 AND 55 THEN '46-55'
                    WHEN age BETWEEN 56 AND 65 THEN '56-65'
                    WHEN age > 65 THEN '65+'
                    ELSE 'Unknown'
                END as bracket,
                count(*) as count
            ")
            ->whereNotNull('age')
            ->groupBy('bracket')
            ->orderByRaw("MIN(age)")
            ->get()
            ->map(fn ($row) => ['bracket' => $row->bracket, 'count' => $row->count])
            ->toArray();

        $recentImports = StagedConflict::where('resolved', false)->count();

        return Inertia::render('Dashboard', [
            'stats' => [
                'total_voters' => $totalVoters,
                'total_addresses' => $totalAddresses,
                'gender_distribution' => $genderDistribution,
                'party_distribution' => $partyDistribution,
                'age_distribution' => $ageDistribution,
                'recent_imports' => $recentImports,
            ],
        ]);
    }

    public function search(Request $request, SearchService $searchService): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
        ]);

        $results = $searchService->search($request->input('q'));

        return response()->json($results);
    }
}
