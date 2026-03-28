<?php

namespace App\Http\Responses;

class ApiResponse
{
    public static function success($data = [], string $message = 'Success', int $status = 200)
    {
        return response()->json([
            'error' => false,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(string $message = 'An error occurred', $data = [], int $status = 500)
    {
        return response()->json([
            'error' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function created($data = [], string $message = 'Resource created successfully')
    {
        return self::success($data, $message, 201);
    }

    public static function notFound(string $message = 'Resource not found')
    {
        return self::error($message, [], 404);
    }

    public static function validation($errors, string $message = 'The given data was invalid.')
    {
        return response()->json([
            'error' => true,
            'message' => $message,
            'errors' => $errors,
        ], 422);
    }

    public static function unauthorized(string $message = 'Unauthorized')
    {
        return self::error($message, [], 401);
    }

    public static function forbidden(string $message = 'Forbidden')
    {
        return self::error($message, [], 403);
    }

    public static function tooMany(string $message = 'Too many requests. Try again later.')
    {
        return self::error($message, [], 429);
    }
}
