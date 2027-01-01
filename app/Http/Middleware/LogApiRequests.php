<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Str::uuid();
        $start = hrtime(true);
        Log::withContext(['request_id' => $id]);
        $response = $next($request);
        $response->headers->set('X-Request-ID', $id);
        Log::info('API request', [
            'method' => $request->method(),
            'route' => $request->route()->uri(),
            'status' => $response->getStatusCode(),
            'user_id' => $request->user()?->id,
            'duration_ms' => round((hrtime(true) - $start) / 1e6, 2),
        ]);
        return $response;
    }
}