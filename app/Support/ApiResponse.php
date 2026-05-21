<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ApiResponse
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public static function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = Response::HTTP_OK,
        array $extra = []
    ): JsonResponse {
        $body = [
            'status' => 'success',
            'status_code' => $statusCode,
            'message' => $message,
        ];

        if (! is_null($data)) {
            $body['data'] = $data;
        }

        return response()->json(array_merge($body, $extra), $statusCode);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public static function error(
        string $message,
        int $statusCode = Response::HTTP_BAD_REQUEST,
        array $extra = []
    ): JsonResponse {
        return response()->json(array_merge([
            'status' => 'error',
            'status_code' => $statusCode,
            'message' => $message,
        ], $extra), $statusCode);
    }
}
