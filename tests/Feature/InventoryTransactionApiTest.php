<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\InventoryTransaction;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_crud_and_admin_delete_work_through_json_api(): void
    {
        $admin = Account::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_ADMIN,
        ]);
        $token = $this->tokenFor($admin);

        $createResponse = $this->withToken($token)->postJson('/api/items', [
            'name' => 'Bond Paper',
            'description' => 'Short bond paper',
            'quantity' => 10,
            'unit' => 'ream',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('data.name', 'Bond Paper')
            ->assertJsonPath('data.quantity', 10);

        $itemId = $createResponse->json('data.id');

        $this->withToken($token)->putJson("/api/items/{$itemId}", [
            'quantity' => 12,
        ])
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data.quantity', 12);

        $this->withToken($token)
            ->deleteJson("/api/items/{$itemId}")
            ->assertOk()
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('message', 'Item deleted successfully.');
    }

    public function test_stock_in_and_stock_out_update_item_quantity(): void
    {
        $account = Account::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_STAFF,
        ]);
        $token = $this->tokenFor($account);

        $item = Item::create([
            'name' => 'Printer Ink',
            'quantity' => 5,
            'unit' => 'bottle',
        ]);

        $this->withToken($token)->postJson('/api/transactions/stock-in', [
            'item_id' => $item->id,
            'quantity' => 10,
            'remarks' => 'Initial delivery',
        ])
            ->assertCreated()
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('data.type', InventoryTransaction::TYPE_STOCK_IN)
            ->assertJsonPath('data.account_id', $account->id)
            ->assertJsonPath('data.quantity', 10);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'quantity' => 15,
        ]);

        $this->withToken($token)->postJson('/api/transactions/stock-out', [
            'item_id' => $item->id,
            'quantity' => 4,
            'remarks' => 'Released to office',
        ])
            ->assertCreated()
            ->assertJsonPath('status_code', 201)
            ->assertJsonPath('data.type', InventoryTransaction::TYPE_STOCK_OUT)
            ->assertJsonPath('data.account_id', $account->id)
            ->assertJsonPath('data.quantity', 4);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'quantity' => 11,
        ]);
    }

    public function test_stock_out_fails_when_quantity_is_not_available(): void
    {
        $account = Account::create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_STAFF,
        ]);
        $token = $this->tokenFor($account);

        $item = Item::create([
            'name' => 'Marker',
            'quantity' => 2,
            'unit' => 'piece',
        ]);

        $this->withToken($token)->postJson('/api/transactions/stock-out', [
            'item_id' => $item->id,
            'quantity' => 3,
        ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('message', 'Insufficient stock for this item.')
            ->assertJsonPath('available_quantity', 2);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_viewer_can_read_but_cannot_write_or_transact(): void
    {
        $viewer = Account::create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => 'password123',
            'role' => Account::ROLE_VIEWER,
        ]);
        $token = $this->tokenFor($viewer);

        $this->withToken($token)
            ->getJson('/api/items')
            ->assertOk()
            ->assertJsonPath('status_code', 200);

        $this->withToken($token)
            ->postJson('/api/items', [
                'name' => 'Notebook',
                'quantity' => 5,
                'unit' => 'piece',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'This account is not authorized to perform this action.');

        $this->withToken($token)
            ->postJson('/api/transactions/stock-in', [
                'item_id' => 1,
                'quantity' => 1,
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'This account is not authorized to perform this action.');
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
