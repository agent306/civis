<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsWhitelisted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $authorized = \App\Models\AuthorizedUser::where('email', $user->email)->first();

        if (!$authorized) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return inertia('Unauthorized')->toResponse($request)->setStatusCode(403);
        }

        if ($user->role !== $authorized->role) {
            $user->update(['role' => $authorized->role]);
        }

        return $next($request);
    }
}
