<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;

abstract class ApiTestCase extends TestCase
{
    protected function getBaseUrl(): string
    {
        return $_ENV['API_BASE_URL'] ?? getenv('API_BASE_URL') ?: 'http://localhost:8000';
    }

    /**
     * Executes an HTTP request to the API.
     */
    protected function request(string $method, string $path, array $data = [], ?string $token = null): array
    {
        $ch = curl_init();

        // Ensure correct URL formatting
        $url = rtrim($this->getBaseUrl(), '/') . '/' . ltrim($path, '/');

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $result = curl_exec($ch);

        // Handle connection failures
        if ($result === false) {
            $error = curl_error($ch);
            throw new RuntimeException("cURL Request Failed to {$url}: {$error}. Is your local server running?");
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $decodedBody = json_decode($result, true);

        return [
            'status' => $statusCode,
            'body' => (json_last_error() === JSON_ERROR_NONE) ? $decodedBody : ($result ?: null)
        ];
    }
}