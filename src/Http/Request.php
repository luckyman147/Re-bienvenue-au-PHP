<?php

declare(strict_types=1);

namespace App\Http;

use App\Env;

final readonly class Request
{
    /**
     * @param array<string, string> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $server
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query,
        public array $post,
        public array $server,
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        /** @var array<string, string> $query */
        $query = $_GET;
        /** @var array<string, string> $server */
        $server = $_SERVER;

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $query,
            $_POST,
            $server
        );
    }

    public function input(string $key, string $default = ''): string
    {
        $val = $this->post[$key] ?? $default;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    public function queryParam(string $key, string $default = ''): string
    {
        $val = $this->query[$key] ?? $default;
        return trim((string) $val);
    }

    public function ip(): string
    {
        $ip = $this->server['REMOTE_ADDR'] ?? '127.0.0.1';

        if (Env::get('TRUST_PROXY_HEADERS', '0') === '1') {
            $ip = $this->server['HTTP_TRUE_CLIENT_IP']
                ?? $this->server['HTTP_CF_CONNECTING_IP']
                ?? $ip;
        }

        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '127.0.0.1';
    }
}
