<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEmailIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->has_email_verified != 1) {
            return response()->json([
                'status'  => 403,
                'message' => 'Please verify your email first.',
            ], 403);
        }

        return $next($request);
    }
}
