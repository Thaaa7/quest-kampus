<?php

namespace App\Support;

use Closure;

/**
 * Router sederhana: rute bernama, grup (prefix/nama/middleware), batasan parameter,
 * dan pengikatan parameter ke model (mis. {report} -> objek Report).
 */
class Router
{
    private array $routes = [];

    private array $named = [];

    private array $group = ['prefix' => '', 'name' => '', 'middleware' => []];

    /** @var array<string, Closure(string): ?object> */
    private array $binders = [];

    private string $path = '/';

    private ?string $currentName = null;

    public function get(string $path, mixed $handler, ?string $name = null, array $where = []): void
    {
        $this->add(['GET', 'HEAD'], $path, $handler, $name, $where);
    }

    public function post(string $path, mixed $handler, ?string $name = null, array $where = []): void
    {
        $this->add(['POST'], $path, $handler, $name, $where);
    }

    public function put(string $path, mixed $handler, ?string $name = null): void
    {
        $this->add(['PUT'], $path, $handler, $name);
    }

    public function patch(string $path, mixed $handler, ?string $name = null): void
    {
        $this->add(['PATCH'], $path, $handler, $name);
    }

    public function delete(string $path, mixed $handler, ?string $name = null): void
    {
        $this->add(['DELETE'], $path, $handler, $name);
    }

    /** @param array{prefix?: string, name?: string, middleware?: array} $attrs */
    public function group(array $attrs, callable $routes): void
    {
        $previous = $this->group;
        $this->group = [
            'prefix' => $previous['prefix'].($attrs['prefix'] ?? ''),
            'name' => $previous['name'].($attrs['name'] ?? ''),
            'middleware' => array_merge($previous['middleware'], $attrs['middleware'] ?? []),
        ];
        $routes($this);
        $this->group = $previous;
    }

    public function bind(string $param, Closure $resolver): void
    {
        $this->binders[$param] = $resolver;
    }

    private function add(array $methods, string $path, mixed $handler, ?string $name, array $where = []): void
    {
        $full = '/'.trim($this->group['prefix'].$path, '/');
        $route = [
            'methods' => $methods,
            'path' => $full,
            'handler' => $handler,
            'middleware' => $this->group['middleware'],
            'where' => $where,
            'name' => $name !== null ? $this->group['name'].$name : null,
        ];
        $this->routes[] = $route;
        if ($route['name'] !== null) {
            $this->named[$route['name']] = $full;
        }
    }

    public function url(string $name, mixed $params = []): string
    {
        if (! isset($this->named[$name])) {
            throw new \InvalidArgumentException("Rute {$name} tidak ada.");
        }
        $params = is_array($params) ? $params : [$params];
        $path = preg_replace_callback('/\{(\w+)\}/', function ($m) use (&$params) {
            $key = array_key_exists($m[1], $params) ? $m[1] : array_key_first(array_filter($params, 'is_int', ARRAY_FILTER_USE_KEY));
            $value = $params[$key] ?? '';
            unset($params[$key]);

            return rawurlencode((string) (is_object($value) ? $value->routeKey() : $value));
        }, $this->named[$name]);

        $params = array_filter($params, fn ($v) => $v !== null);

        return url($path).($params ? '?'.http_build_query($params) : '');
    }

    public function currentPath(): string
    {
        return $this->path;
    }

    public function is(string $name): bool
    {
        return $this->currentName === $name;
    }

    /** Cari rute yang cocok lalu jalankan middleware dan handler-nya. */
    public function dispatch(Request $request): void
    {
        $uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = parse_url(base_url(), PHP_URL_PATH) ?: '';
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = preg_replace('#^/index\.php#', '', $uri);
        $this->path = '/'.trim($uri, '/');
        $method = $request->method();

        $allowed = false;
        foreach ($this->routes as $route) {
            $params = $this->match($route, $this->path);
            if ($params === null) {
                continue;
            }
            if (! in_array($method, $route['methods'], true)) {
                $allowed = true;
                continue;
            }

            $this->currentName = $route['name'];
            if ($method !== 'GET' && $method !== 'HEAD') {
                $this->verifyCsrf($request);
            }
            foreach ($route['middleware'] as $middleware) {
                Middleware::handle($middleware, $request);
            }
            foreach ($params as $key => $value) {
                if (isset($this->binders[$key])) {
                    $params[$key] = ($this->binders[$key])($value) ?? abort(404);
                }
            }

            $output = $this->call($route['handler'], $request, array_values($params));
            if ($method === 'GET' && is_string($output)) {
                $_SESSION['_previous_url'] = current_url();
            }
            echo $output;

            return;
        }

        abort($allowed ? 405 : 404);
    }

    private function match(array $route, string $path): ?array
    {
        $regex = preg_replace_callback('/\{(\w+)\}/', function ($m) use ($route) {
            $allowed = $route['where'][$m[1]] ?? null;

            return '(?P<'.$m[1].'>'.($allowed ? implode('|', array_map('preg_quote', $allowed)) : '[^/]+').')';
        }, $route['path']);

        if (! preg_match('#^'.$regex.'$#', $path, $matches)) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    private function call(mixed $handler, Request $request, array $params): mixed
    {
        if ($handler instanceof Closure) {
            return $handler($request, ...$params);
        }
        if (is_string($handler)) {
            return (new $handler)($request, ...$params);
        }
        [$class, $method] = $handler;

        return (new $class)->$method($request, ...$params);
    }

    private function verifyCsrf(Request $request): void
    {
        $token = (string) $request->input('_token', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (! isset($_SESSION['_csrf']) || ! hash_equals($_SESSION['_csrf'], $token)) {
            abort(419, 'Sesi halaman sudah kedaluwarsa.');
        }
    }
}
