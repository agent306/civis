<?php

namespace App\Http\Controllers;

use App\Models\Voter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoterController extends Controller
{
    public function index(Request $request): Response
    {
        $voters = Voter::query()
            ->with(['party', 'island.atoll', 'voterBox', 'address'])
            ->when($request->input('search'), function ($query, $search) {
                $query->whereRaw('name % ?', [$search])
                    ->orWhereRaw('voter_id % ?', [$search])
                    ->orWhereRaw('mobile % ?', [$search])
                    ->orderByRaw('similarity(name, ?) DESC', [$search]);
            })
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Voters/Index', [
            'voters' => $voters,
            'filters' => $request->only('search'),
        ]);
    }

    public function show(Voter $voter): Response
    {
        $voter->load(['party', 'island.atoll', 'voterBox', 'address']);

        return Inertia::render('Voters/Show', [
            'voter' => $voter,
        ]);
    }
}
