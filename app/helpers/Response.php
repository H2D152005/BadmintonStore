<?php

declare(strict_types=1);

namespace Store\Helpers;

final class Response
{
    public static function redirect(string $page, array $query = []): never
    {
        header('Location: ' . \route($page, $query), true, 303);
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }
}
