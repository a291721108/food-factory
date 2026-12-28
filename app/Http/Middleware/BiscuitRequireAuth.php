<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BiscuitRequireAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('web')->check()) {
            if ($request->expectsJson()) return response()->json(['message'=>'请先登录。'],401);
            return redirect()->guest(route('biscuit.login'));
        }
        return $next($request);
    }
}
