<?php

declare(strict_types=1);

namespace PageCarton\Http;

/** Maps "METHOD /path/{param}" patterns to handlers. Parameters match one path segment. */
final class Router
{
    /** @var list<array{method:string,regex:string,names:list<string>,handler:callable}> */
    private array $routes = [];

    /** @param callable(Request,array<string,string>):Response $handler */
    public function add(string $method, string $pattern, callable $handler): void
    {
        preg_match_all('/\{([a-z_]+)\}/', $pattern, $names);
        $regex = '#^' . preg_replace('/\\\\\{[a-z_]+\\\\\}/', '([^/]+)', preg_quote($pattern, '#')) . '$#';
        $this->routes[] = ['method' => strtoupper($method), 'regex' => $regex, 'names' => $names[1], 'handler' => $handler];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $match)) {
                continue;
            }
            if ($route['method'] !== $request->method && !($route['method'] === 'GET' && $request->method === 'HEAD')) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = [];
            foreach ($route['names'] as $index => $name) {
                $params[$name] = rawurldecode($match[$index + 1]);
            }

            return ($route['handler'])($request, $params);
        }
        if ($allowed !== []) {
            return Response::error(405, 'METHOD_NOT_ALLOWED', 'Method not allowed.')->withHeader('Allow', implode(', ', array_unique($allowed)));
        }

        return Response::error(404, 'NOT_FOUND', 'Route not found.');
    }
}
