<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $input;
    private array $files;
    private array $headers;

    public function __construct(
        string $method = 'GET',
        string $path = '/',
        array $query = [],
        array $input = [],
        array $files = [],
        array $headers = []
    ) {
        $this->method = strtoupper($method);
        $this->path = $path;
        $this->query = $query;
        $this->input = $input;
        $this->files = $files;
        $this->headers = $headers;
    }

    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        $path = parse_url($uri, PHP_URL_PATH) ?? '/';
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = rtrim(dirname($scriptName), '/');

        if ($base !== '' && $base !== '/' && strpos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base));
        }

        $path = '/' . trim($path, '/');
        $path = $path === '/' || $path === '/index.php' ? '/' : $path;

        $query = [];
        parse_str((string) (parse_url($uri, PHP_URL_QUERY) ?? ''), $query);

        $input = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '', true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        } elseif (stripos($contentType, 'application/x-www-form-urlencoded') !== false && $method !== 'POST') {
            parse_str((string) file_get_contents('php://input'), $input);
        }

        if (isset($input['_method'])) {
            $method = strtoupper((string) $input['_method']);
            unset($input['_method']);
        }

        return new self(
            strtoupper($method),
            $path,
            $query,
            $input,
            $_FILES,
            self::readHeaders()
        );
    }

    private static function readHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', strtolower(substr($key, 5)));
                $headers[$name] = $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
        }

        return $headers;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->input[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->input;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->input);
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]) && is_uploaded_file($this->files[$key]['tmp_name'] ?? '');
    }

    public function header(string $key, mixed $default = null): mixed
    {
        return $this->headers[strtolower($key)] ?? $default;
    }

    public function wantsJson(): bool
    {
        return stripos($this->header('accept', ''), 'application/json') !== false
            || stripos($this->header('content-type', ''), 'application/json') !== false;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
