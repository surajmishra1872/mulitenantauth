<?php

namespace App\Http\Middleware;

use App\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantConnection
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientCode = $request->header('X-Client-Code') ?? $request->input('client_code');

        if (! $clientCode) {
            return response()->json(['message' => 'X-Client-Code header is required'], 400);
        }

        try {
            TenantService::configure($clientCode);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Invalid client code'], 404);
        }

        return $next($request);
    }
}