<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthService
{
    private const DEFAULT_DEVICE_NAME = 'mobile-app';

    /**
     * Register a new standard user and issue a Sanctum access token.
     *
     * @param  array{name: string, username: string, email: string, password: string, device_name?: string|null}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = new User([
                'name' => $data['name'],
                'username' => strtolower($data['username']),
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
            ]);

            // Explicitly enforce safe defaults so public registration can never elevate privileges.
            $user->role = User::ROLE_USER;
            $user->is_active = true;
            $user->save();

            $deviceName = $data['device_name'] ?? self::DEFAULT_DEVICE_NAME;
            $token = $user->createToken($deviceName)->plainTextToken;

            return [
                'user' => $user,
                'token' => $token,
            ];
        });
    }

    /**
     * Authenticate an existing user by email and password and issue a Sanctum token.
     *
     * @param  array{email: string, password: string, device_name?: string|null}  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array
    {
        $user = User::query()
            ->where('email', strtolower($credentials['email']))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid email or password.');
        }

        if (! $user->is_active) {
            throw new AccessDeniedHttpException('Your account is inactive. Please contact support.');
        }

        $deviceName = $credentials['device_name'] ?? self::DEFAULT_DEVICE_NAME;
        $token = $user->createToken($deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Revoke only the authenticated user's current access token.
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
