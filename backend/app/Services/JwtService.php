<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use RuntimeException;
use stdClass;

class JwtService
{
    public function makeAccessToken(User $user): string
    {
        return $this->make($user, 'access', (int) Config::get('jwt.ttl', 15));
    }

    public function makeRefreshToken(User $user): string
    {
        return $this->make($user, 'refresh', (int) Config::get('jwt.refresh_ttl', 10080));
    }

    public function decode(string $token): stdClass
    {
        return JWT::decode($token, new Key($this->secret(), Config::get('jwt.algo', 'HS256')));
    }

    public function ttlSeconds(): int
    {
        return (int) Config::get('jwt.ttl', 15) * 60;
    }

    public function refreshTtlSeconds(): int
    {
        return (int) Config::get('jwt.refresh_ttl', 10080) * 60;
    }

    private function make(User $user, string $type, int $ttl): string
    {
        $now = Carbon::now();

        return JWT::encode([
            'iss' => config('app.url'),
            'sub' => (string) $user->getKey(),
            'typ' => $type,
            'iat' => $now->timestamp,
            'exp' => $now->copy()->addMinutes($ttl)->timestamp,
        ], $this->secret(), Config::get('jwt.algo', 'HS256'));
    }

    private function secret(): string
    {
        $secret = (string) Config::get('jwt.secret');

        if ($secret === '') {
            throw new RuntimeException('JWT secret is not configured.');
        }

        return $secret;
    }
}
