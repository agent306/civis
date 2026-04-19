<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Party;
use App\Models\Voter;
use App\Models\VoterBox;
use App\Models\VoterInteraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CallCenterController extends Controller
{
    public function index(Request $request): Response
    {
        $voters = Voter::query()
            ->with(['party', 'island.atoll', 'voterBox'])
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereRaw('name % ?', [$search])
                        ->orWhereRaw('voter_id % ?', [$search])
                        ->orWhereRaw('mobile % ?', [$search]);
                })->orderByRaw('similarity(name, ?) DESC', [$search]);
            })
            ->when($request->input('party_id'), fn ($q, $v) => $q->where('party_id', $v))
            ->when($request->input('age_min'), fn ($q, $v) => $q->where('age', '>=', (int) $v))
            ->when($request->input('age_max'), fn ($q, $v) => $q->where('age', '<=', (int) $v))
            ->when($request->input('voter_box_id'), fn ($q, $v) => $q->where('voter_box_id', $v))
            ->when($request->input('gender'), fn ($q, $v) => $q->where('gender', $v))
            ->paginate(50)
            ->withQueryString();

        $parties = Party::orderBy('name')->get(['id', 'name']);
        $voterBoxes = VoterBox::with('island.atoll')->orderBy('box_name')->get();

        // Due callbacks: callbacks where callback_at <= now
        $dueCallbacks = CallLog::query()
            ->whereNotNull('callback_at')
            ->where('callback_at', '<=', now())
            ->where('user_id', $request->user()->id)
            ->with(['voter.party', 'voter.island.atoll', 'voter.voterBox'])
            ->orderBy('callback_at')
            ->limit(20)
            ->get();

        return Inertia::render('CallCenter/Index', [
            'voters' => $voters,
            'parties' => $parties,
            'voterBoxes' => $voterBoxes,
            'dueCallbacks' => $dueCallbacks,
            'outcomeOptions' => CallLog::OUTCOME_LABELS,
            'filters' => $request->only(['search', 'party_id', 'age_min', 'age_max', 'voter_box_id', 'gender']),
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

    public function logCall(Request $request, string $voterId): JsonResponse
    {
        $request->validate([
            'outcome' => ['required', 'string', 'in:' . implode(',', CallLog::ALL_OUTCOMES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'callback_at' => ['nullable', 'date', 'after:now'],
        ]);

        $callLog = CallLog::create([
            'voter_id' => $voterId,
            'user_id' => $request->user()->id,
            'outcome' => $request->input('outcome'),
            'notes' => $request->input('notes'),
            'callback_at' => $request->input('callback_at'),
        ]);

        return response()->json(['call_log' => $callLog->load('voter')]);
    }

    public function callHistory(Request $request, string $voterId): JsonResponse
    {
        $logs = CallLog::where('voter_id', $voterId)
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json(['call_logs' => $logs]);
    }

    public function dismissCallback(Request $request, CallLog $callLog): JsonResponse
    {
        if ($callLog->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $callLog->update(['callback_at' => null]);

        return response()->json(['message' => 'Callback dismissed.']);
    }
}
