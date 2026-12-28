<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** After a Manager resets a password, the user may only use the profile page until they change it. */
class EnsureMustChangePassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('profile.edit', 'profile.password', 'logout')) {
            return redirect()->route('profile.edit')
                ->with('error', 'Your password was reset. Please set a new password before continuing.');
        }

        return $next($request);
    }
}
