<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireFirstLoginSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->needsFirstLoginSetup()) {
            return $next($request);
        }

        if ($request->routeIs('profile.first-login.setup')) {
            return $next($request);
        }

        $dashboardRoute = match (strtoupper((string) $user->role)) {
            'ADMIN', 'SUPERADMIN', 'KEPALA_DAERAH', 'BUPATI', 'DINAS' => 'admin.dashboard',
            'OPERATOR' => 'operator.dashboard',
            'PETUGAS', 'PENGAWAS' => 'petugas.dashboard',
            'MONITORING' => 'monitoring.dashboard',
            default => 'login',
        };

        if ($request->routeIs($dashboardRoute)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Selesaikan penggantian sandi login pertama untuk melanjutkan.',
                'data' => null,
                'meta' => ['timestamp' => now()->toIso8601String()],
            ], 423);
        }

        return redirect()->route($dashboardRoute);
    }
}
