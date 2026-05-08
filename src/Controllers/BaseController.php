<?php

namespace App\Controllers;

use App\Response;

abstract class BaseController
{
    /**
     * Safely grabs and parses the JSON request body.
     */
    protected function getJsonInput(): array
    {
        // Enforce Content-Type
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (strpos($contentType, 'application/json') === false) {
            Response::json(415, ['error' => 'API only accepts application/json']);
        }

        // Read raw body
        $rawInput = file_get_contents("php://input");

        // Check for empty body
        if (trim($rawInput) === '') {
            Response::json(400, ['error' => 'Request body is empty']);
        }

        // Decode JSON body
        $data = json_decode($rawInput, true);

        // Validate JSON payload
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            Response::json(400, ['error' => 'Malformed JSON payload']);
        }

        return $data;
    }
}