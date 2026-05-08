<?php

namespace App\Controllers;

use PDO;
use App\{Auth\JwtHandler, Response};


class AuthController extends BaseController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Handle new user registration.
     */
    public function register(): void
    {
        $data = $this->getJsonInput();

        $username = isset($data['username']) ? trim((string) $data['username']) : '';
        $password = isset($data['password']) ? (string) $data['password'] : '';

        if ($username === '' || $password === '') {
            Response::json(400, ['error' => 'Username and password are required']);
        }

        if (strlen($password) < 8) {
            Response::json(400, ['error' => 'Password must be at least 8 characters long']);
        }

        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            Response::json(409, ['error' => 'Username already exists']);
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        if ($stmt->execute([$username, $hashedPassword])) {
            Response::json(201, ['message' => 'User registered successfully']);
        } else {
            Response::json(500, ['error' => 'Failed to register user']);
        }
    }

    /**
     * Authenticate an existing user and return a JWT.
     */
    public function login(): void
    {
        $data = $this->getJsonInput();

        $username = isset($data['username']) ? trim((string) $data['username']) : '';
        $password = isset($data['password']) ? (string) $data['password'] : '';

        if ($username === '' || $password === '') {
            Response::json(400, ['error' => 'Username and password are required']);
        }

        $stmt = $this->db->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $token = JwtHandler::encode(['user_id' => (int) $user['id']]);

            Response::json(200, ['token' => $token]);
        } else {
            // Use a generic error message to prevent user enumeration
            Response::json(401, ['error' => 'Invalid username or password']);
        }
    }
}