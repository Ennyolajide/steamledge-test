<?php

require __DIR__ . '/../vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

function cleanupTestDatabase(): void
{
    $dbFile = __DIR__ . '/../test_database.sqlite';
    if (file_exists($dbFile)) {
        unlink($dbFile);
    }
}

// Remove the test database if it exists
cleanupTestDatabase();

// Start PHP's built-in web server
$baseUrl = $_ENV['API_BASE_URL'] ?? getenv('API_BASE_URL') ?: 'http://localhost:8000';
$parsedUrl = parse_url($baseUrl);
$host = $parsedUrl['host'] ?? 'localhost';
$port = $parsedUrl['port'] ?? 8000;

$command = sprintf(
    'DB_FILE=test_database.sqlite php -S %s:%d -t %s > /dev/null 2>&1 & echo $!',
    $host,
    $port,
    __DIR__ . '/../public'
);

// Execute the command and get the PID
$output = [];
exec($command, $output);
$pid = (int) $output[0];

// ANSI escape codes for styling
$boldCyan = "\033[1;36m";
$boldGreen = "\033[1;32m";
$reset = "\033[0m";

echo "\n{$boldCyan}[🚀] Starting Test Environment{$reset}\n";
echo "  ↳ API Server running on: {$boldGreen}http://{$host}:{$port}{$reset} (PID: {$pid})\n\n";

// Wait for the server to boot up
sleep(1);

// Register a shutdown function to kill the server when tests finish
register_shutdown_function(function () use ($pid) {
    $boldYellow = "\033[1;33m";
    $reset = "\033[0m";

    echo "\n{$boldYellow}[🛑] Shutting down Test Environment...{$reset}\n";
    exec('kill ' . $pid);

    cleanupTestDatabase();
});
