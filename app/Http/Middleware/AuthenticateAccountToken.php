<?php

namespace App\Http\Middleware;

use App\Models\Account;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAccountToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return ApiResponse::error(
                'Authentication token is required.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        $account = Account::where('api_token_hash', hash('sha256', $token))->first();

        if (! $account) {
            return ApiResponse::error(
                'Invalid authentication token.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        if ($account->status !== 'active') {
            return ApiResponse::error(
                'This account is inactive.',
                Response::HTTP_FORBIDDEN
            );
        }

        $request->attributes->set('acting_account', $account);

        return $next($request);
    }
}
