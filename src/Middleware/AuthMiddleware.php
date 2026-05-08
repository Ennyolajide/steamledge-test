<?php

namespace App\Middleware;

use App\{Auth\JwtHandler, Response};

class AuthMiddleware
{
    /**
     * Validates the JWT and returns the User ID.
     * * @return int Returns the user ID strictly (halts execution if invalid).
     */
    public static function authenticate(): int
    {
        // Handle various server environments for authorization header extraction
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

        if (!$authHeader && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        // Validate Bearer token format
        if (strpos($authHeader, 'Bearer ') !== 0) {
            Response::json(401, ['error' => 'Unauthorized: Missing or invalid token format']);
        }

        // Isolate the token string
        $token = substr($authHeader, 7);

        // Parse and validate token payload
        $payload = JwtHandler::decode($token);

        if (!$payload || empty($payload['user_id'])) {
            Response::json(401, ['error' => 'Unauthorized: Invalid or expired token']);
        }

        // Return strictly typed user ID
        return (int) $payload['user_id'];
    }
}