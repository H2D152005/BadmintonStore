<?php

declare(strict_types=1);

namespace Store\Config;

final class Environment
{
    private array $local;

    public function __construct()
    {
        $path = __DIR__ . '/local.php';
        $this->local = is_file($path) ? require $path : [];
    }

    public function get(string $key, string $default = ''): string
    {
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }

        return (string) ($this->local[$key] ?? $default);
    }

    public function secureCookie(): bool
    {
        return filter_var($this->get('APP_SECURE_COOKIE'), FILTER_VALIDATE_BOOLEAN)
            || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
    }
}
