<?php

namespace App\Http\Middleware;

use App\Models\Reservation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AutoCheckoutReservations
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Cache::add('reservations:auto-checkout:throttle', true, now()->addMinute())) {
            Reservation::autoCheckoutExpired();
        }

        return $next($request);
    }
}