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

    public function test_staff_can_update_only_their_own_profile_fields(): void
    {
        $staff = Account::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_STAFF,
            'status' => 'active',
        ]);

        $this->withToken($this->tokenFor($staff))->putJson("/api/accounts/{$staff->id}", [
            'name' => 'Updated Staff User',
            'email' => 'updated-staff@example.com',
            'password' => 'newpassword123',
            'contact_number' => '09170000001',
            'role' => Account::ROLE_ADMIN,
            'status' => 'inactive',
        ])
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.name', 'Updated Staff User')
            ->assertJsonPath('data.email', 'updated-staff@example.com')
            ->assertJsonPath('data.contact_number', '09170000001')
            ->assertJsonPath('data.role', Account::ROLE_STAFF)
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('accounts', [
            'id' => $staff->id,
            'name' => 'Updated Staff User',
            'email' => 'updated-staff@example.com',
            'contact_number' => '09170000001',
            'role' => Account::ROLE_STAFF,
            'status' => 'active',
        ]);
    }

    public function test_staff_cannot_update_another_account(): void
    {
        $staff = Account::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_STAFF,
        ]);

        $target = Account::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_VIEWER,
        ]);

        $this->withToken($this->tokenFor($staff))->putJson("/api/accounts/{$target->id}", [
            'name' => 'Should Not Update',
        ])
            ->assertForbidden()
            ->assertJsonPath('status_code', 403)
            ->assertJsonPath('message', 'Staff accounts can only update their own account.');

        $this->assertDatabaseHas('accounts', [
            'id' => $target->id,
            'name' => 'Target User',
        ]);
    }

    public function test_viewer_cannot_update_even_their_own_account(): void
    {
        $viewer = Account::create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_VIEWER,
        ]);

        $this->withToken($this->tokenFor($viewer))->putJson("/api/accounts/{$viewer->id}", [
            'name' => 'Updated Viewer User',
        ])
            ->assertForbidden()
            ->assertJsonPath('status_code', 403)
            ->assertJsonPath('message', 'This account is not authorized to perform this action.');

        $this->assertDatabaseHas('accounts', [
            'id' => $viewer->id,
            'name' => 'Viewer User',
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
