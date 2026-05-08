<?php

namespace App;

class Router
{
    private array $routes = [];
    private $notFound;

    // Catches get(), post(), put(), patch(), delete() dynamically
    public function __call(string $method, array $args): void
    {
        $path = $args[0];
        $callback = $args[1];

        // Group routes by HTTP Method. Use '~' as delimiters to avoid escaping slashes.
        $this->routes[strtoupper($method)]["~^{$path}$~"] = $callback;
    }

    public function set404(callable $callback): void
    {
        $this->notFound = $callback;
    }

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Cleanly extracts the path, ignoring ?query=strings
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        // Only loop through routes that match the current HTTP method
        foreach ($this->routes[$method] ?? [] as $pattern => $callback) {
            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // Remove the full match (index 0)

                // Pass the captured groups (like the ID) to the callback
                $callback(...$matches);
                return;
            }
        }

        // Fallback for 404
        if ($this->notFound) {
            call_user_func($this->notFound);
        } else {
            http_response_code(404);
            echo '404 Not Found';
        }
    }
}
