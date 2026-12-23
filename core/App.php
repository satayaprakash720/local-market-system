<?php
// core/App.php

class App
{
    protected $controller = 'Auth';
    protected $method = 'login';
    protected $params = [];

    /** Default method for each controller when no method is given in the URL */
    protected $defaultMethods = [
        'auth'     => 'login',
        'admin'    => 'dashboard',
        'customer' => 'dashboard',
        'farmer'   => 'dashboard',
    ];

    public function __construct()
    {
        $url = $this->parseUrl();

        // Controller
        if (isset($url[0]) && $url[0] !== '') {
            $controllerName = ucfirst(strtolower($url[0]));
            $controllerPath = __DIR__ . '/../app/controllers/' . $controllerName . '.php';

            if (file_exists($controllerPath)) {
                $this->controller = $controllerName;
                $this->method     = $this->defaultMethods[strtolower($controllerName)] ?? $this->method;
                unset($url[0]);
            } else {
                $this->notFound();
                return;
            }
        }

        require_once __DIR__ . '/../app/controllers/' . $this->controller . '.php';
        $this->controller = new $this->controller;

        // Method (remove the method segment first so params can be counted)
        if (isset($url[1]) && $url[1] !== '') {
            $requestedMethod = $url[1];
            unset($url[1]);
            $this->params = $url ? array_values($url) : [];

            if (method_exists($this->controller, $requestedMethod) && $this->isPublicMethod($requestedMethod)) {
                $this->method = $requestedMethod;
            } else {
                $this->notFound();
                return;
            }
        } elseif (!method_exists($this->controller, $this->method)) {
            $this->notFound();
            return;
        } else {
            // Params
            $this->params = $url ? array_values($url) : [];
        }

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    protected function isPublicMethod(string $method): bool
    {
        if (str_starts_with($method, '__')) {
            return false;
        }
        try {
            $ref = new ReflectionMethod($this->controller, $method);
            return $ref->isPublic() && !$ref->isStatic() && $ref->getNumberOfRequiredParameters() <= count($this->params);
        } catch (ReflectionException $e) {
            return false;
        }
    }

    protected function notFound(): void
    {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>404 Not Found</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:60px;">'
            . '<h1>404</h1><p>The page you requested was not found.</p>'
            . '<p><a href="' . htmlspecialchars(BASE_URL . '/marketplace') . '">Back to Marketplace</a></p>'
            . '</body></html>';
    }

    protected function parseUrl()
    {
        if (isset($_GET['url'])) {
            $url = filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL);
            return $url === '' ? [] : explode('/', $url);
        }
        return [];
    }
}
