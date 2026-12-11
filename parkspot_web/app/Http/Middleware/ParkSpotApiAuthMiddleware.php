<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParkSpotApiAuthMiddleware
{
    public function __construct(protected AuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required. Please sign in again.',
            ], 401);
        }

        $claims = $this->auth->verifyApiToken($token);
        if (!$claims) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired session token. Please sign in again.',
            ], 401);
        }

        $authUid = (string)$claims['uid'];
        $routeUid = $request->route('idUser');
        if ($routeUid !== null && (string)$routeUid !== $authUid) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: you can only access your own account data.',
            ], 403);
        }

        $bodyUid = $request->input('id_user');
        if ($bodyUid !== null && (string)$bodyUid !== '' && (string)$bodyUid !== $authUid) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: authenticated user does not match request user.',
            ], 403);
        }

        $request->attributes->set('parkspot_api_user', [
            'id_user' => $authUid,
            'role' => (string)($claims['role'] ?? 'member'),
        ]);

        return $next($request);
    }
}
