<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Router;
use App\Response;
use App\Database;
use App\Controllers\AuthController;
use App\Controllers\NoteController;

// Load Environment Variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

// Global Exception Handler
set_exception_handler(function (\Throwable $e) {
    Response::json(500, ['error' => 'Internal Server Error']);
});

// Global Headers
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle CORS Preflight Requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Initialize Database & Controllers
$db = Database::getConnection();

$authController = new AuthController($db);
$noteController = new NoteController($db);

$router = new Router();

// Base Route
$router->get('/api', function () {
    Response::json(200, ['message' => 'Welcome to Notes API']);
});

// Auth Routes
$router->post('/api/auth/register', [$authController, 'register']);
$router->post('/api/auth/login', [$authController, 'login']);

// Note Routes
$router->get('/api/notes', [$noteController, 'index']);
$router->post('/api/notes', [$noteController, 'create']);
$router->put('/api/notes/(\d+)', [$noteController, 'update']);
$router->delete('/api/notes/(\d+)', [$noteController, 'delete']);

// 404 Handler
$router->set404(function () {
    Response::json(404, ['error' => 'Endpoint not found']);
});

$router->run();
