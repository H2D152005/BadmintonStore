<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

spl_autoload_register(static function (string $class): void {
    $parts = explode('\\', $class);
    if (count($parts) !== 3 || $parts[0] !== 'Store') {
        return;
    }

    $root = dirname(__DIR__);
    $directory = match ($parts[1]) {
        'Config' => $root . '/config',
        'Controllers', 'Helpers', 'Middleware', 'Models', 'Services' => __DIR__ . '/' . strtolower($parts[1]),
        default => null,
    };
    if ($directory !== null && is_file($directory . '/' . $parts[2] . '.php')) {
        require $directory . '/' . $parts[2] . '.php';
    }
});
