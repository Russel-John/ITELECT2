<?php

namespace Tests\Feature;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_crud_works_through_json_api(): void
    {
        $admin = Account::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_ADMIN,
        ]);
        $token = $this->tokenFor($admin);

        $createResponse = $this->withToken($token)->postJson('/api/accounts', [
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'contact_number' => '09171234567',
            'role' => Account::ROLE_STAFF,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('data.email', 'staff@example.com')
            ->assertJsonPath('data.role', Account::ROLE_STAFF);

        $accountId = $createResponse->json('data.id');

        $this->withToken($token)->getJson("/api/accounts/{$accountId}")
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.name', 'Staff User');

        $this->withToken($token)->putJson("/api/accounts/{$accountId}", [
            'name' => 'Updated Staff User',
        ])
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.name', 'Updated Staff User');

        $this->withToken($token)->getJson('/api/accounts')
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)
            ->deleteJson("/api/accounts/{$accountId}")
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Account deleted successfully.');

        $this->assertDatabaseMissing('accounts', [
            'id' => $accountId,
        ]);
    }

    public function test_non_admin_accounts_cannot_delete(): void
    {
        $staff = Account::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_STAFF,
        ]);
        $token = $this->tokenFor($staff);

        $target = Account::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_VIEWER,
        ]);

        $this->withToken($token)
            ->deleteJson("/api/accounts/{$target->id}")
            ->assertForbidden()
            ->assertJsonPath('status_code', 403)
            ->assertJsonPath('message', 'This account is not authorized to perform this action.');

        $this->assertDatabaseHas('accounts', [
            'id' => $target->id,
        ]);
    }

    public function test_validation_errors_return_http_status_code_in_json(): void
    {
        $admin = Account::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_ADMIN,
        ]);

        $this->withToken($this->tokenFor($admin))->postJson('/api/accounts', [
            'name' => '',
            'email' => 'not-an-email',
        ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_missing_api_resource_returns_http_status_code_in_json(): void
    {
        $viewer = Account::create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_VIEWER,
        ]);

        $this->withToken($this->tokenFor($viewer))->getJson('/api/accounts/999')
            ->assertNotFound()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('status_code', 404)
            ->assertJsonPath('message', 'Resource not found.');
    }

    private function tokenFor(Account $account): string
    {
        $token = 'test-token-'.$account->id;

        $account->forceFill([
            'api_token_hash' => hash('sha256', $token),
        ])->save();

        return $token;
    }
}
