<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_successfully_with_uuid_and_sanctum_token(): void
    {
        $payload = [
            'name' => 'Aarav Sharma',
            'username' => 'Aarav_Dev',
            'email' => 'Aarav@Example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'role' => 'admin', // Must be ignored by public registration
            'is_active' => false,
        ];

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Registration successful',
                'data' => [
                    'token_type' => 'Bearer',
                    'user' => [
                        'name' => 'Aarav Sharma',
                        'username' => 'aarav_dev',
                        'email' => 'aarav@example.com',
                        'role' => User::ROLE_USER,
                        'is_active' => true,
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'username',
                        'email',
                        'phone',
                        'avatar',
                        'bio',
                        'role',
                        'is_active',
                        'email_verified_at',
                        'created_at',
                        'updated_at',
                    ],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $userId = $response->json('data.user.id');
        $this->assertTrue(Str::isUuid($userId));

        $user = User::query()->findOrFail($userId);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $userId,
        ]);
    }

    public function test_duplicate_email_registration_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'username' => 'existing_user',
        ]);

        $response = $this->postJson('/api/v1/register', [
            'name' => 'New User',
            'username' => 'new_user',
            'email' => 'EXISTING@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_duplicate_username_registration_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'first@example.com',
            'username' => 'taken_name',
        ]);

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Second User',
            'username' => 'TAKEN_NAME',
            'email' => 'second@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure(['errors' => ['username']]);
    }

    public function test_registration_rejects_short_or_unconfirmed_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Short Pass',
            'username' => 'shortpass',
            'email' => 'short@example.com',
            'password' => '1234567',
            'password_confirmation' => 'different',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'learner@skillscroll.test',
            'password' => Hash::make('MySecretPass1!'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'learner@skillscroll.test',
            'password' => 'MySecretPass1!',
            'device_name' => 'android-pixel-9',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'token_type' => 'Bearer',
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                    ],
                ],
            ])
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_invalid_login_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'learner@skillscroll.test',
            'password' => Hash::make('CorrectPass1!'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'learner@skillscroll.test',
            'password' => 'WrongPassword!',
        ]);

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Invalid email or password.',
            ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'blocked@skillscroll.test',
            'password' => Hash::make('ValidPass1!'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'blocked@skillscroll.test',
            'password' => 'ValidPass1!',
        ]);

        $response->assertForbidden()
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_authenticated_user_can_access_me_endpoint(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'User profile retrieved successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => User::ROLE_USER,
                    ],
                ],
            ])
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token')
            ->assertJsonMissingPath('data.token');
    }

    public function test_unauthenticated_user_cannot_access_protected_endpoints(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated',
            ]);

        $this->postJson('/api/v1/logout')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated',
            ]);
    }

    public function test_logout_revokes_only_the_current_access_token(): void
    {
        $user = User::factory()->create();
        $currentToken = $user->createToken('device-1')->plainTextToken;
        $otherToken = $user->createToken('device-2')->plainTextToken;

        $this->assertCount(2, $user->tokens);

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->postJson('/api/v1/logout');

        $logoutResponse->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Logout successful',
            ]);

        $this->assertCount(1, $user->fresh()->tokens);

        // Clear cached Sanctum guard state before probing the next requests.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$otherToken)
            ->getJson('/api/v1/me')
            ->assertOk();
    }
}
