<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Router;
use App\Response;
use App\Database;
use App\Controllers\AuthController;
use App\Controllers\NoteController;


// Initialize Database & Controllers
$db = Database::getConnection();

$authController = new AuthController($db);
$noteController = new NoteController($db);

$router = new Router();



$router->run();
