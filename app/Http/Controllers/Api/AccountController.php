<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(
            Account::latest()->get(),
            'Accounts retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:accounts,email'],
            'password' => ['required', 'string', 'min:8'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'role' => ['sometimes', Rule::in(Account::ROLES)],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $account = Account::create($data);

        return ApiResponse::success(
            $account,
            'Account created successfully.',
            Response::HTTP_CREATED
        );
    }

    public function show(Account $account): JsonResponse
    {
        return ApiResponse::success(
            $account,
            'Account retrieved successfully.'
        );
    }

    public function update(Request $request, Account $account): JsonResponse
    {
        $actingAccount = $request->attributes->get('acting_account');

        if (
            $actingAccount instanceof Account
            && $actingAccount->role === Account::ROLE_STAFF
            && $actingAccount->id !== $account->id
        ) {
            return ApiResponse::error(
                'Staff accounts can only update their own account.',
                Response::HTTP_FORBIDDEN
            );
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('accounts', 'email')->ignore($account->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'role' => ['sometimes', Rule::in(Account::ROLES)],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        if ($actingAccount instanceof Account && $actingAccount->role === Account::ROLE_STAFF) {
            $data = collect($data)->only([
                'name',
                'email',
                'password',
                'contact_number',
            ])->all();
        }

        $account->update($data);

        return ApiResponse::success(
            $account->fresh(),
            'Account updated successfully.'
        );
    }

    public function destroy(Account $account): JsonResponse
    {
        $account->delete();

        return ApiResponse::success(
            message: 'Account deleted successfully.'
        );
    }
}
