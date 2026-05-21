<?php

namespace App\Http\Middleware;

use App\Models\Account;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $account = $request->attributes->get('acting_account');

        if (! $account instanceof Account) {
            return ApiResponse::error(
                'Authentication token is required.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        if (! in_array($account->role, $roles, true)) {
            return ApiResponse::error(
                'This account is not authorized to perform this action.',
                Response::HTTP_FORBIDDEN
            );
        }

        return $next($request);
    }
}
