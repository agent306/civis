<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\CallLog;
use App\Models\Island;
use App\Models\Party;
use App\Models\Voter;
use App\Models\VoterBox;
use App\Models\VoterInteraction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

        $interactions = VoterInteraction::where('voter_id', $voter->voter_id)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        $callLogs = CallLog::where('voter_id', $voter->voter_id)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Voters/Show', [
            'voter' => $voter,
            'interactions' => $interactions,
            'callLogs' => $callLogs,
        ]);
    }

    public function create(): Response
    {
        $parties = Party::orderBy('name')->get(['id', 'name']);
        $islands = Island::with('atoll')->orderBy('name')->get();
        $voterBoxes = VoterBox::orderBy('box_name')->get(['id', 'consit', 'box_name']);

        return Inertia::render('Voters/Create', [
            'parties' => $parties,
            'islands' => $islands,
            'voterBoxes' => $voterBoxes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'voter_id' => ['required', 'string', 'max:20', 'unique:voters,voter_id'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:M,F'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'party_id' => ['nullable', 'exists:parties,id'],
            'island_id' => ['nullable', 'exists:islands,id'],
            'address_id' => ['nullable', 'exists:addresses,id'],
            'voter_box_id' => ['nullable', 'exists:voter_boxes,id'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'voter-photos/' . Str::uuid() . '.' . $file->getClientOriginalExtension();
            Storage::disk('public')->put($filename, file_get_contents($file->getRealPath()));
            $validated['photo'] = '/storage/' . $filename;
        }

        Voter::create($validated);

        return redirect()->route('voters.show', $validated['voter_id'])
            ->with('success', 'Voter created successfully.');
    }

    public function edit(Voter $voter): Response
    {
        $voter->load(['party', 'island.atoll', 'voterBox', 'address']);

        $parties = Party::orderBy('name')->get(['id', 'name']);
        $islands = Island::with('atoll')->orderBy('name')->get();
        $voterBoxes = VoterBox::orderBy('box_name')->get(['id', 'consit', 'box_name']);

        return Inertia::render('Voters/Edit', [
            'voter' => $voter,
            'parties' => $parties,
            'islands' => $islands,
            'voterBoxes' => $voterBoxes,
        ]);
    }

    public function update(Request $request, Voter $voter): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:M,F'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'party_id' => ['nullable', 'exists:parties,id'],
            'island_id' => ['nullable', 'exists:islands,id'],
            'address_id' => ['nullable', 'exists:addresses,id'],
            'voter_box_id' => ['nullable', 'exists:voter_boxes,id'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'voter-photos/' . Str::uuid() . '.' . $file->getClientOriginalExtension();
            Storage::disk('public')->put($filename, file_get_contents($file->getRealPath()));
            $validated['photo'] = '/storage/' . $filename;
        } else {
            unset($validated['photo']);
        }

        $voter->update($validated);

        return redirect()->route('voters.show', $voter->voter_id)
            ->with('success', 'Voter updated successfully.');
    }

    public function storeVisit(Request $request, Voter $voter): JsonResponse
    {
        $validated = $request->validate([
            'visit_type' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'visited_at' => ['nullable', 'date'],
        ]);

        $interaction = VoterInteraction::create([
            'voter_id' => $voter->voter_id,
            'user_id' => $request->user()->id,
            'visit_type' => $validated['visit_type'],
            'other_details' => $validated['notes'] ?? null,
            'visited_at' => $validated['visited_at'] ?? now(),
        ]);

        return response()->json(['interaction' => $interaction->load('user')]);
    }

    public function searchAddresses(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $addresses = Address::query()
            ->with(['island.atoll'])
            ->where(function ($q) use ($search) {
                $q->whereRaw('name % ?', [$search])
                  ->orWhereRaw('name_dv % ?', [$search]);
            })
            ->orderByRaw('similarity(name, ?) DESC', [$search])
            ->limit(15)
            ->get(['id', 'name', 'name_dv', 'island_id'])
            ->map(fn ($a) => [
                'id'         => $a->id,
                'name'       => $a->name,
                'name_dv'    => $a->name_dv,
                'island'     => $a->island?->name,
                'island_dv'  => $a->island?->name_dv,
                'atoll'      => $a->island?->atoll?->name,
                'atoll_code' => $a->island?->atoll?->code,
            ]);

        return response()->json($addresses);
    }
}
