<?php
declare(strict_types=1);

/** Router minimale: percorsi con parametri numerici {id}. */
final class Router
{
    private array $routes = [];

    public function get(string $path, callable $h): void
    {
        $this->routes[] = ['GET', $path, $h];
    }

    public function post(string $path, callable $h): void
    {
        $this->routes[] = ['POST', $path, $h];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        foreach ($this->routes as [$m, $p, $h]) {
            if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) {
                continue;
            }
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $p) . '$#';
            if (preg_match($regex, $path, $mm)) {
                $params = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
                $h(...array_map('intval', array_values($params)));
                return;
            }
        }
        not_found();
    }
}
