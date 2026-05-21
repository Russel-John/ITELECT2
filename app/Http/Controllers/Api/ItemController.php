<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ItemController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(
            Item::latest()->get(),
            'Items retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:50'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $item = Item::create($data);

        return ApiResponse::success(
            $item,
            'Item created successfully.',
            Response::HTTP_CREATED
        );
    }

    public function show(Item $item): JsonResponse
    {
        return ApiResponse::success(
            $item,
            'Item retrieved successfully.'
        );
    }

    public function update(Request $request, Item $item): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'unit' => ['sometimes', 'required', 'string', 'max:50'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $item->update($data);

        return ApiResponse::success(
            $item->fresh(),
            'Item updated successfully.'
        );
    }

    public function destroy(Item $item): JsonResponse
    {
        $item->delete();

        return ApiResponse::success(
            message: 'Item deleted successfully.'
        );
    }
}
