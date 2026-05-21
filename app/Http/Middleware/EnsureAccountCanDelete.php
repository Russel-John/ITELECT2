<?php

namespace App\Http\Middleware;

use App\Models\Account;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountCanDelete
{
    public function handle(Request $request, Closure $next): Response
    {
        $accountId = $request->header('X-Account-Id');

        if (! $accountId) {
            return ApiResponse::error(
                'Deleting requires an X-Account-Id header.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        $account = Account::find($accountId);

        if (! $account) {
            return ApiResponse::error(
                'The account in X-Account-Id was not found.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        if (! $account->canDeleteRecords()) {
            return ApiResponse::error(
                'Only admin accounts can delete records.',
                Response::HTTP_FORBIDDEN
            );
        }

        $request->attributes->set('acting_account', $account);

        return $next($request);
    }
}
