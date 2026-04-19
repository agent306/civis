<?php

namespace App\Http\Controllers;

use App\Models\AuthorizedUser;
use App\Models\User;
use App\Models\UserOperationalRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function users(Request $request): Response
    {
        $users = User::query()
            ->with('operationalRoles')
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'availableRoles' => UserOperationalRole::ALL_ROLES,
            'roleLabels' => UserOperationalRole::ROLE_LABELS,
            'filters' => $request->only(['search']),
        ]);
    }

    public function updateRoles(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'roles' => ['required', 'array'],
            'roles.*' => ['string', 'in:' . implode(',', UserOperationalRole::ALL_ROLES)],
        ]);

        $existingRoles = $user->operationalRoles()->pluck('role')->toArray();
        $newRoles = $request->input('roles');

        // Remove roles that are no longer assigned
        $user->operationalRoles()
            ->whereNotIn('role', $newRoles)
            ->delete();

        // Add new roles
        $rolesToAdd = array_diff($newRoles, $existingRoles);
        foreach ($rolesToAdd as $role) {
            $user->operationalRoles()->create(['role' => $role]);
        }

        $user->load('operationalRoles');

        return response()->json([
            'user' => $user,
            'message' => 'Roles updated successfully.',
        ]);
    }

    public function whitelist(Request $request): Response
    {
        $entries = AuthorizedUser::query()
            ->when($request->input('search'), function ($query, $search) {
                $query->where('email', 'ilike', "%{$search}%");
            })
            ->orderBy('email')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Admin/Whitelist', [
            'entries' => $entries,
            'filters' => $request->only(['search']),
        ]);
    }

    public function addWhitelist(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'unique:authorized_users,email'],
            'role' => ['required', 'string', 'in:admin,staff,viewer'],
        ]);

        AuthorizedUser::create([
            'email' => strtolower($request->input('email')),
            'role' => $request->input('role'),
        ]);

        return back()->with('success', 'User added to whitelist.');
    }

    public function updateWhitelist(Request $request, AuthorizedUser $authorizedUser): RedirectResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'in:admin,staff,viewer'],
        ]);

        $authorizedUser->update(['role' => $request->input('role')]);

        // Sync the role to the actual user if they exist
        $user = User::where('email', $authorizedUser->email)->first();
        if ($user) {
            $user->update(['role' => $request->input('role')]);
        }

        return back()->with('success', 'Whitelist entry updated.');
    }

    public function removeWhitelist(AuthorizedUser $authorizedUser): RedirectResponse
    {
        $authorizedUser->delete();

        return back()->with('success', 'User removed from whitelist.');
    }
}
