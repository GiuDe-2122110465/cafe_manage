<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
   /**
 * Handle an incoming request.
 *
 * @param  \Illuminate\Http\Request  $request
 * @param  \Closure  $next
 * @param  string[]  ...$roles
 * @return \Symfony\Component\HttpFoundation\Response 
 */
public function handle(Request $request, Closure $next, ...$roles)
{
    // Nếu không có yêu cầu role nào (mảng $roles trống) 
    // thì cho phép đi tiếp (dành cho các route public)
    if (empty($roles)) {
        return $next($request);
    }

    $user = $request->user();

    // Nếu có yêu cầu role mà không có user hoặc role không khớp mới chặn
    if (!$user || !in_array($user->role, $roles)) {
        return response()->json([
            'message' => 'Bạn không có quyền truy cập chức năng này.',
            'debug_role' => $user ? $user->role : 'Guest'
        ], 403);
    }

    return $next($request);
}
}
