<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentBusiness
{
    /**
     * Resolve the business the user is working in, sending users without one to create a business.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $business = $user->currentBusiness();

        if ($business === null) {
            return to_route('businesses.create');
        }

        $user->switchBusiness($business);

        return $next($request);
    }
}
