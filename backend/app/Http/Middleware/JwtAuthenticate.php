<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Firebase\JWT\ExpiredException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(config('jwt.access_cookie')) ?? $request->bearerToken();

        if ($token === null) {
            return $this->unauthorized('Missing access token.');
        }

        try {
            $payload = $this->jwt->decode($token);
            throw_unless(($payload->typ ?? null) === 'access', new \RuntimeException('Invalid token type.'));

            $user = User::query()->find($payload->sub ?? null);
        } catch (ExpiredException) {
            return $this->unauthorized('Token expired.');
        } catch (Throwable) {
            return $this->unauthorized('Invalid token.');
        }

        if ($user === null) {
            return $this->unauthorized('User not found.');
        }

        $request->setUserResolver(fn (): User => $user);

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return ApiResponse::error($message, Response::HTTP_UNAUTHORIZED);
    }
}
