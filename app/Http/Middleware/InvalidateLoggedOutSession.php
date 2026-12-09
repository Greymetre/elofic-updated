<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Kills a session that was logged out but then written back to storage.
 *
 * On logout the old session file is deleted, but a request that was still
 * running (e.g. a dashboard AJAX call) saves the old, logged-in session again
 * when it finishes and hands the browser the old cookie back. Without this
 * guard the user is silently "logged in" again and the next form submit
 * fails with 419. Logout records the old session id; any request that still
 * carries it gets a fresh, unauthenticated session.
 */
class InvalidateLoggedOutSession
{
    public static function cacheKey(string $sessionId): string
    {
        return 'logged_out_session:' . sha1($sessionId);
    }

    public static function remember(string $sessionId): void
    {
        Cache::put(self::cacheKey($sessionId), true, now()->addMinutes(max((int) config('session.lifetime', 120), 60)));
    }

    public function handle(Request $request, Closure $next)
    {
        if ($request->hasSession()) {
            $session = $request->session();

            if (Cache::has(self::cacheKey($session->getId()))) {
                Auth::guard('web')->forgetUser();
                $session->invalidate();
                $session->regenerateToken();
            }
        }

        return $next($request);
    }
}
