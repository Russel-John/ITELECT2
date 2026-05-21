<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Item;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class InventoryTransactionController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(
            InventoryTransaction::with(['item', 'account'])
                ->latest()
                ->get(),
            'Transactions retrieved successfully.'
        );
    }

    public function stockIn(Request $request): JsonResponse
    {
        $data = $this->validateTransaction($request);
        $account = $request->attributes->get('acting_account');

        return DB::transaction(function () use ($data, $account) {
            $item = Item::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
            $item->increment('quantity', $data['quantity']);

            $transaction = InventoryTransaction::create([
                'item_id' => $item->id,
                'account_id' => $account->id,
                'type' => InventoryTransaction::TYPE_STOCK_IN,
                'quantity' => $data['quantity'],
                'remarks' => $data['remarks'] ?? null,
                'transacted_at' => $data['transacted_at'] ?? now(),
            ]);

            return ApiResponse::success(
                $transaction->load(['item', 'account']),
                'Stock-in transaction completed successfully.',
                Response::HTTP_CREATED
            );
        });
    }

    public function stockOut(Request $request): JsonResponse
    {
        $data = $this->validateTransaction($request);
        $account = $request->attributes->get('acting_account');

        return DB::transaction(function () use ($data, $account) {
            $item = Item::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();

            if ($item->quantity < $data['quantity']) {
                return ApiResponse::error(
                    'Insufficient stock for this item.',
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    ['available_quantity' => $item->quantity]
                );
            }

            $item->decrement('quantity', $data['quantity']);

            $transaction = InventoryTransaction::create([
                'item_id' => $item->id,
                'account_id' => $account->id,
                'type' => InventoryTransaction::TYPE_STOCK_OUT,
                'quantity' => $data['quantity'],
                'remarks' => $data['remarks'] ?? null,
                'transacted_at' => $data['transacted_at'] ?? now(),
            ]);

            return ApiResponse::success(
                $transaction->load(['item', 'account']),
                'Stock-out transaction completed successfully.',
                Response::HTTP_CREATED
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTransaction(Request $request): array
    {
        return $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string'],
            'transacted_at' => ['sometimes', 'date'],
        ]);
    }
}
