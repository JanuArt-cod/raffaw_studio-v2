<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $module, string $action): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($module, $action)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses tindakan ini.');
        }

        return $next($request);
    }
}