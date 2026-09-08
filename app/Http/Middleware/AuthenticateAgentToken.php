<?php

namespace App\Http\Middleware;

use App\Models\Agent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAgentToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.agent_api.enabled', false)) {
            return response()->json(['message' => 'Agent API is disabled.'], 403);
        }

        $authorization = $request->header('Authorization');

        if ($authorization === null || ! preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
            return response()->json(['message' => 'Missing bearer token.'], 401);
        }

        $provided = $matches[1];
        $agent = Agent::query()->get()
            ->first(fn (Agent $candidate) => hash_equals($candidate->api_token_hash, hash('sha256', $provided)));

        if ($agent === null) {
            return response()->json(['message' => 'Invalid bearer token.'], 401);
        }

        if ($agent->status !== 'active') {
            return response()->json(['message' => 'Agent is disabled.'], 403);
        }

        $agent->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('agent', $agent);

        return $next($request);
    }
}