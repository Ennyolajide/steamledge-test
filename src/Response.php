<?php

namespace App;

class Response
{
    /**
     * Terminates execution and outputs a standard JSON response.
     * 
     * @param int $statusCode HTTP response code
     * @param mixed $data Payload to be JSON-encoded (optional)
     */
    public static function json(int $statusCode, mixed $data = null): void
    {
        // Set HTTP status code header
        http_response_code($statusCode);

        // Output JSON payload if data is provided
        if ($data !== null) {
            echo json_encode($data);
        }

        // Halt further script execution to prevent accidental output
        exit;
    }
}
