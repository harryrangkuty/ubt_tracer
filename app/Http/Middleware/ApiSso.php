<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\{Auth, Cache, Http, Log};

/**
 * Token auth for external apps: "Authorization: Bearer <SSO token>".
 * The token is validated against the SSO /api/me endpoint (same as the Sso web middleware),
 * then mapped to a local user via sso_id so created_by / updated_by are filled correctly.
 */
class ApiSso
{
    public function handle($request, Closure $next)
    {
        $token = $request->bearerToken();
        $context = [
            'request_id' => $request->header('X-Request-ID'),
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
            'has_bearer_token' => (bool) $token,
        ];

        if (!$token) {
            Log::warning('API SSO request rejected: missing token', $context);
            return response()->json(['status' => 'error', 'message' => 'Token tidak ditemukan.'], 401);
        }

        // cache successful lookups for a short time so we don't hit SSO on every request
        $payload = Cache::remember('api-sso:' . sha1($token), 60, function () use ($token) {
            try {
                $res = Http::withToken($token)
                    ->withoutVerifying()
                    ->timeout(10)
                    ->get(config('services.sidara.url') . '/api/me');

                if (!$res->successful()) {
                    Log::warning('API SSO token validation failed', [
                        'request_id' => request()->header('X-Request-ID'),
                        'status' => $res->status(),
                    ]);
                    return null;
                }

                return $res->json() ?: null;
            } catch (\Throwable $e) {
                Log::error('API SSO validation request failed', [
                    'request_id' => request()->header('X-Request-ID'),
                    'exception' => $e,
                ]);
                return null;
            }
        });

        if (!$payload || empty($payload['id'])) {
            Log::warning('API SSO request rejected: invalid token', $context);
            return response()->json(['status' => 'error', 'message' => 'Token tidak valid atau kedaluwarsa.'], 401);
        }

        $user = User::where('sso_id', $payload['id'])->first();
        if (!$user) {
            Log::warning('API SSO request rejected: user not registered', $context + [
                'sso_user_id' => $payload['id'],
            ]);
            return response()->json(['status' => 'error', 'message' => 'User tidak terdaftar di aplikasi ini.'], 403);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn() => $user);

        return $next($request);
    }
}
