<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:accounts,email'],
            'password' => ['required', 'string', 'min:8'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'role' => ['sometimes', Rule::in(Account::ROLES)],
        ]);

        $account = Account::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'contact_number' => $data['contact_number'] ?? null,
            'role' => $data['role'] ?? Account::ROLE_STAFF,
        ]);

        $token = $this->issueToken($account);

        return ApiResponse::success(
            [
                'account' => $account->fresh(),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            'Account registered successfully.',
            Response::HTTP_CREATED
        );
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = Account::where('email', $data['email'])->first();

        if (! $account || ! $account->password || ! Hash::check($data['password'], $account->password)) {
            return ApiResponse::error(
                'Invalid login credentials.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        if ($account->status !== 'active') {
            return ApiResponse::error(
                'This account is inactive.',
                Response::HTTP_FORBIDDEN
            );
        }

        $token = $this->issueToken($account);

        return ApiResponse::success(
            [
                'account' => $account->fresh(),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            'Login successful.'
        );
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $request->attributes->get('acting_account'),
            'Authenticated account retrieved successfully.'
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $account = $request->attributes->get('acting_account');
        $account->forceFill(['api_token_hash' => null])->save();

        return ApiResponse::success(
            message: 'Logout successful.'
        );
    }

    private function issueToken(Account $account): string
    {
        $token = Str::random(80);

        $account->forceFill([
            'api_token_hash' => hash('sha256', $token),
            'last_login_at' => now(),
        ])->save();

        return $token;
    }
}
