<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleFinanceRouting
{
    public function handle(Request $request, Closure $next): Response
    {
        $headers = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
        ];

        if ($request->method() === 'OPTIONS') {
            return response('', 200, $headers);
        }

        if (preg_match('~^budgets/recurring-items/([^/]+)$~', $request->path(), $matches)
            && ! ctype_digit($matches[1])) {
            return response()->json(['success' => false, 'error' => 'Invalid recurring item ID'], 400, $headers);
        }

        $getPaths = [
            'budgets/current' => 'GET, PUT',
            'budgets/recurring-items' => 'GET, POST',
            'transactions' => 'GET, POST',
            'reports/monthly-spending' => 'GET',
        ];
        if ($request->method() === 'HEAD' && isset($getPaths[$request->path()])) {
            return response()->json(['success' => false, 'error' => 'Method not allowed'], 405, [
                ...$headers,
                'Allow' => $getPaths[$request->path()],
            ]);
        }

        $response = $next($request);
        $response->headers->add($headers);

        return $response;
    }
}
