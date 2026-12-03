<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleFinanceRouting
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->method() === 'OPTIONS') {
            return response('', 200, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
            ]);
        }

        if (preg_match('~^budgets/recurring-items/([^/]+)$~', $request->path(), $matches)
            && ! ctype_digit($matches[1])) {
            return response()->json(['success' => false, 'error' => 'Invalid recurring item ID'], 400);
        }

        return $next($request);
    }
}
