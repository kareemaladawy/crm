<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs request id, acting user id, and any route-bound entity id — never
 * request bodies or query strings, which may carry contact/deal PII
 * (constitution: Security & Compliance Requirements).
 */
class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        /** @var Response $response */
        $response = $next($request);

        $entityId = collect($request->route()?->parameters() ?? [])
            ->first(fn ($value) => is_object($value) && method_exists($value, 'getKey'));

        Log::channel('request')->info('api_request', [
            'request_id' => $requestId,
            'user_id' => $request->user()?->id,
            'entity_id' => $entityId?->getKey(),
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }
}
