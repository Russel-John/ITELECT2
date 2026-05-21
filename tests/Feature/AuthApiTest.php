<?php

namespace Tests\Feature;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_me_and_logout_work_through_json_api(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'contact_number' => '09171234567',
            'role' => Account::ROLE_ADMIN,
        ]);

        $registerResponse
            ->assertCreated()
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('data.account.email', 'admin@example.com')
            ->assertJsonPath('data.account.role', Account::ROLE_ADMIN)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.account.password')
            ->assertJsonMissingPath('data.account.api_token_hash');

        $token = $registerResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@example.com');

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.token_type', 'Bearer');

        $loginToken = $loginResponse->json('data.token');

        $this->withToken($loginToken)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->withToken($loginToken)
            ->getJson('/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid authentication token.');
    }

    public function test_protected_system_routes_require_authentication(): void
    {
        $this->getJson('/api/items')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Authentication token is required.');

        $this->postJson('/api/transactions/stock-in', [
            'item_id' => 1,
            'quantity' => 1,
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Authentication token is required.');
    }

    public function test_invalid_login_credentials_are_rejected(): void
    {
        Account::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_STAFF,
        ]);

        $this->postJson('/api/login', [
            'email' => 'staff@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid login credentials.');
    }
}
