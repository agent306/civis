<?php

namespace App\Http\Controllers;

use App\Models\Voter;
use App\Models\VoterAttendance;
use App\Models\VoterBox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ObserverController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $assignedRole = $user->operationalRoles()
            ->where('role', 'voting_day_observer')
            ->first();

        $boxId = $request->input('box_id', $assignedRole?->assigned_box_id);

        $voterBox = $boxId ? VoterBox::with('island.atoll')->find($boxId) : null;

        $voters = [];
        $totalAssigned = 0;
        $totalVoted = 0;

        if ($voterBox) {
            $voters = Voter::query()
                ->where('voter_box_id', $voterBox->id)
                ->with(['party', 'attendance'])
                ->orderBy('name')
                ->get()
                ->map(function (Voter $voter) {
                    return [
                        'voter_id' => $voter->voter_id,
                        'name' => $voter->name,
                        'photo' => $voter->photo,
                        'gender' => $voter->gender,
                        'age' => $voter->age,
                        'party' => $voter->party,
                        'has_voted' => $voter->attendance !== null,
                        'voted_at' => $voter->attendance?->voted_at?->toISOString(),
                    ];
                });

            $totalAssigned = $voters->count();
            $totalVoted = $voters->where('has_voted', true)->count();
        }

        $availableBoxes = VoterBox::with('island.atoll')
            ->withCount('voters')
            ->orderBy('box_name')
            ->get();

        return Inertia::render('Observer/Index', [
            'voterBox' => $voterBox,
            'voters' => $voters,
            'totalAssigned' => $totalAssigned,
            'totalVoted' => $totalVoted,
            'availableBoxes' => $availableBoxes,
        ]);
    }

    public function markVoted(Request $request, string $voterId): JsonResponse
    {
        $request->validate([
            'voter_box_id' => ['required', 'integer', 'exists:voter_boxes,id'],
        ]);

        $existing = VoterAttendance::where('voter_id', $voterId)
            ->where('voter_box_id', $request->input('voter_box_id'))
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'status' => 'unmarked',
                'voter_id' => $voterId,
            ]);
        }

        $attendance = VoterAttendance::create([
            'voter_id' => $voterId,
            'voter_box_id' => $request->input('voter_box_id'),
            'marked_by' => $request->user()->id,
            'voted_at' => now(),
        ]);

        return response()->json([
            'status' => 'marked',
            'voter_id' => $voterId,
            'voted_at' => $attendance->voted_at->toISOString(),
            'marked_by' => $request->user()->name,
        ]);
    }

    public function tally(Request $request, int $boxId): JsonResponse
    {
        $totalAssigned = Voter::where('voter_box_id', $boxId)->count();
        $totalVoted = VoterAttendance::where('voter_box_id', $boxId)->count();

        $recentVotes = VoterAttendance::where('voter_box_id', $boxId)
            ->with('voter:voter_id,name')
            ->orderByDesc('voted_at')
            ->limit(10)
            ->get()
            ->map(fn ($a) => [
                'voter_id' => $a->voter_id,
                'voter_name' => $a->voter?->name,
                'voted_at' => $a->voted_at->toISOString(),
            ]);

        return response()->json([
            'total_assigned' => $totalAssigned,
            'total_voted' => $totalVoted,
            'recent_votes' => $recentVotes,
        ]);
    }
}
