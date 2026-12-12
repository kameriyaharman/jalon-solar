<?php

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/') . '/?$#';
        $this->routes[] = [strtoupper($method), $regex, $handler];
    }

    public function get(string $p, callable $h): void { $this->add('GET', $p, $h); }
    public function post(string $p, callable $h): void { $this->add('POST', $p, $h); }
    public function put(string $p, callable $h): void { $this->add('PUT', $p, $h); }
    public function delete(string $p, callable $h): void { $this->add('DELETE', $p, $h); }
    public function any(string $p, callable $h): void { $this->add('ANY', $p, $h); }

    public function dispatch(string $method, string $path): bool
    {
        $path = rtrim($path, '/') ?: '/';
        foreach ($this->routes as [$m, $regex, $handler]) {
            if (($m === $method || $m === 'ANY' || ($m === 'GET' && $method === 'HEAD')) && preg_match($regex, $path, $mt)) {
                $params = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler(...array_values(array_map('urldecode', $params)));
                return true;
            }
        }
        return false;
    }
}
