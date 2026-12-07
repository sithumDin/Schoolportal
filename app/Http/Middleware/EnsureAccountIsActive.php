<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Logs out a teacher whose account was disabled while they were signed in. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->isActive()) {
            Auth::logout();
            $request->session()->invalidate();

            abort_if($request->expectsJson(), 401);

            return redirect()->route('login')->withErrors(['login' => __('auth.disabled')]);
        }

        return $next($request);
    }
}
