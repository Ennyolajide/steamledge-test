<?php

namespace App\Auth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JwtHandler
{
    private static function getSecret(): string
    {
        return $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: 'fallback_secret_key_change_me_in_prod';
    }

    private static function getAlgorithm(): string
    {
        return $_ENV['JWT_ALGO'] ?? getenv('JWT_ALGO') ?: 'HS256';
    }

    // Identifier for the token issuer
    private static function getIssuer(): string
    {
        return getenv('APP_URL') ?: 'http://localhost:8000';
    }

    public static function encode(array $payload): string
    {
        $issuedAt = time();
        $expire = $issuedAt + 3600; // 1 hour

        // Standard JWT claims
        $tokenPayload = array_merge([
            'iss' => self::getIssuer(), // Issuer (Who created the token)
            'aud' => self::getIssuer(), // Audience (Who the token is intended for)
            'iat' => $issuedAt,         // Issued at
            'nbf' => $issuedAt,         // Not before (Token isn't valid before this time)
            'exp' => $expire            // Expiration time
        ], $payload);

        return JWT::encode($tokenPayload, self::getSecret(), self::getAlgorithm());
    }

    public static function decode(string $token): ?array
    {
        // Allow 60-second leeway to account for clock skew between client and server
        JWT::$leeway = 60;

        try {
            $decoded = JWT::decode($token, new Key(self::getSecret(), self::getAlgorithm()));
            return (array) $decoded;
        } catch (Exception $e) {
            // Log failure reason for server diagnostics
            error_log('JWT Validation Failed: ' . $e->getMessage());

            return null;
        }
    }
}