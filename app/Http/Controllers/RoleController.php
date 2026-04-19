<?php

namespace App\Http\Controllers;

use App\Models\UserOperationalRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'in:' . implode(',', UserOperationalRole::ALL_ROLES)],
        ]);

        $role = $request->input('role');
        $user = $request->user();

        if (!$user->hasOperationalRole($role)) {
            return back()->with('error', 'You do not have access to this role.');
        }

        $request->session()->put('active_operational_role', $role);

        $redirectMap = [
            UserOperationalRole::DOOR_TO_DOOR => '/field',
            UserOperationalRole::CALL_CENTER => '/callcenter',
            UserOperationalRole::VOTING_DAY_OBSERVER => '/observer',
        ];

        return redirect($redirectMap[$role] ?? '/');
    }
}
