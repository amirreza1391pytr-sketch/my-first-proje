<?php
declare(strict_types=1);
namespace App\Core;

use App\Controllers\ErrorController;

/**
 * DarsBox — مسیریاب مرکزی (Clean URL): متد + الگوی مسیر + میان‌افزار + کنترلر
 */
final class Router
{
    /** @var array<int, array{method: string, regex: string, params: array<int, string>, handler: callable|array, middleware: array<int, string>}> */
    private array $routes = [];
    /** @var array<string, callable> */
    private array $middleware = [];

    public function get(string $path, $handler, array $middleware = []): void { $this->add('GET', $path, $handler, $middleware); }
    public function post(string $path, $handler, array $middleware = []): void { $this->add('POST', $path, $handler, array_merge($middleware, ['csrf'])); }

    public function add(string $method, string $path, $handler, array $middleware = []): void
    {
        $params = [];
        $regex = preg_replace_callback('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', static function (array $m) use (&$params): string {
            $params[] = $m[1];
            return '([^/]+)';
        }, $path) ?? $path;
        $this->routes[] = ['method' => strtoupper($method), 'regex' => '#^' . $regex . '$#', 'params' => $params, 'handler' => $handler, 'middleware' => $middleware];
    }

    public function middleware(string $name, callable $fn): void { $this->middleware[$name] = $fn; }

    public function dispatch(Request $request): Response
    {
        View::setActiveRequest($request);   // برای Response::view: تشخیص درخواست «بخشی» (ناوبری بدون رفرش)
        $methodAllowed = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) { continue; }
            array_shift($m);
            if ($route['method'] !== $request->method && !($route['method'] === 'GET' && $request->method === 'HEAD')) { $methodAllowed = true; continue; }
            $params = [];
            foreach ($route['params'] as $i => $name) { $params[$name] = rawurldecode($m[$i] ?? ''); }
            return $this->runPipeline($route['middleware'], $request, static function () use ($route, $request, $params): Response {
                $handler = $route['handler'];
                if (is_array($handler) && count($handler) === 2) {
                    $controller = new $handler[0]();
                    return $controller->{$handler[1]}($request, $params);
                }
                return $handler($request, $params);
            });
        }
        if ($methodAllowed) { return (new ErrorController())->methodNotAllowed($request); }
        return (new ErrorController())->notFound($request);
    }

    /** @param array<int, string> $names */
    private function runPipeline(array $names, Request $request, callable $core): Response
    {
        $next = $core;
        for ($i = count($names) - 1; $i >= 0; $i--) {
            $name = $names[$i];
            $mw = $this->middleware[$name] ?? null;
            if ($mw === null) { continue; }
            $prev = $next;
            $next = static function () use ($mw, $request, $prev): Response { return $mw($request, $prev); };
        }
        return $next();
    }
}
