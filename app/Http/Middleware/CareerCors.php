<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CareerCors
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/careers/applications')) {
            return $next($request);
        }
        $origins = ['https://www.intercocina.com'];
        if (app()->environment('local')) {
            $origins[] = 'http://localhost:3000';
        }
        $origin = $request->header('Origin');
        $allowed = in_array($origin, $origins, true);
        if ($origin && ! $allowed) {
            return response()->json(['message' => 'Origine non autorisée'], 403);
        }
        $response = $request->isMethod('OPTIONS') ? response('', 204) : $next($request);
        $response->setVary('Origin', false);
        if ($allowed) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Methods', 'POST, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Accept, Content-Type');
            $response->headers->set('Access-Control-Max-Age', '600');
        }

        return $response;
    }
}
