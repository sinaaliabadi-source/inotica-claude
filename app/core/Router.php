<?php
/**
 * Router — مسیریاب سبک با پشتیبانی پارامتر پویا
 * الگو: /product/{slug}, /download/{token}
 * هندلر: [ControllerClass::class, 'method']  یا  callable
 */
final class Router
{
    /** @var array<int,array{method:string,pattern:string,regex:string,vars:string[],handler:mixed}> */
    private array $routes = [];
    private string $basePath = '';

    public function __construct()
    {
        // اگر اپ در زیرپوشه نصب شده باشد، مسیر پایه از BASE_URL استخراج می‌شود
        $path = parse_url((string) config('base_url', ''), PHP_URL_PATH);
        $this->basePath = $path ? rtrim($path, '/') : '';
    }

    public function get(string $pattern, $handler): void  { $this->add('GET', $pattern, $handler); }
    public function post(string $pattern, $handler): void { $this->add('POST', $pattern, $handler); }
    public function any(string $pattern, $handler): void  { $this->add('GET', $pattern, $handler); $this->add('POST', $pattern, $handler); }

    private function add(string $method, string $pattern, $handler): void
    {
        $vars = [];
        $regex = preg_replace_callback('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', function ($m) use (&$vars) {
            $vars[] = $m[1];
            return '([^/]+)';
        }, $pattern);
        $regex = '#^' . $regex . '$#u';

        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'regex'   => $regex,
            'vars'    => $vars,
            'handler' => $handler,
        ];
    }

    /** مسیر درخواستی نسبت به basePath */
    private function currentPath(): string
    {
        $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $uri  = rawurldecode($uri);
        if ($this->basePath !== '' && str_starts_with($uri, $this->basePath)) {
            $uri = substr($uri, strlen($this->basePath));
        }
        $uri = '/' . ltrim($uri, '/');
        return ($uri !== '/') ? rtrim($uri, '/') : '/';
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $path = $this->currentPath();
        $pathMatchedButMethod = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $pathMatchedButMethod = true;
                continue;
            }
            array_shift($m);
            $params = array_combine($route['vars'], $m) ?: [];
            $this->invoke($route['handler'], $params);
            return;
        }

        abort($pathMatchedButMethod ? 405 : 404);
    }

    private function invoke($handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $action] = $handler;
            $controller = new $class();
            $controller->$action($params);
            return;
        }
        if (is_callable($handler)) {
            $handler($params);
            return;
        }
        abort(500, 'Invalid route handler');
    }
}
