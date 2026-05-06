<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\JwtService;
use Firebase\JWT\ExpiredException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::query()->create($request->validated());

        return $this->respondWithToken($user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return $this->respondWithToken($user);
    }

    public function refresh(Request $request): JsonResponse
    {
        $token = $request->cookie(config('jwt.refresh_cookie'));

        if ($token === null) {
            return ApiResponse::error('Missing refresh token.', 401);
        }

        try {
            $payload = $this->jwt->decode($token);

            if (($payload->typ ?? null) !== 'refresh') {
                return ApiResponse::error('Invalid refresh token.', 401);
            }

            $user = User::query()->find($payload->sub ?? null);
        } catch (ExpiredException) {
            return ApiResponse::error('Refresh token expired.', 401);
        } catch (Throwable) {
            return ApiResponse::error('Invalid refresh token.', 401);
        }

        if ($user === null) {
            return ApiResponse::error('User not found.', 401);
        }

        return $this->respondWithToken($user, includeRefreshToken: false);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(['user' => UserResource::make($request->user())]);
    }

    public function logout(): JsonResponse
    {
        return ApiResponse::message('Logged out.')
            ->withoutCookie(config('jwt.access_cookie'))
            ->withoutCookie(config('jwt.refresh_cookie'));
    }

    private function respondWithToken(User $user, int $status = 200, bool $includeRefreshToken = true): JsonResponse
    {
        $accessToken = $this->jwt->makeAccessToken($user);
        $refreshToken = $this->jwt->makeRefreshToken($user);
        $response = ApiResponse::success(new AuthTokenResource([
            'user' => $user,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->ttlSeconds(),
        ]), status: $status);

        $response->cookie($this->cookie(config('jwt.access_cookie'), $accessToken, $this->jwt->ttlSeconds()));

        if ($includeRefreshToken) {
            $response->cookie($this->cookie(config('jwt.refresh_cookie'), $refreshToken, $this->jwt->refreshTtlSeconds()));
        }

        return $response;
    }

    private function cookie(string $name, string $value, int $ttlSeconds): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie(
            name: $name,
            value: $value,
            minutes: (int) ceil($ttlSeconds / 60),
            path: '/',
            domain: null,
            secure: (bool) config('jwt.cookie_secure'),
            httpOnly: true,
            raw: false,
            sameSite: config('jwt.cookie_same_site'),
        );
    }
}
