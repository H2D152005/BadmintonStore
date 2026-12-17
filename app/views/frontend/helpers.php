<?php

declare(strict_types=1);

function e(string|int $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function param(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim(substr($value, 0, 240)) : $default;
}

function route(string $page = 'home', array $query = []): string
{
    return './' . ($page === 'home' && !$query ? '' : '?' . http_build_query(['page'=>$page] + $query));
}

function asset(string $file): string
{
    $url = './assets/' . $file;
    if (preg_match('/\.(?:css|js)\z/iD', $file)) {
        $path = dirname(__DIR__, 3) . '/public/assets/' . $file;
        if (is_file($path)) {
            return $url . '?v=' . filemtime($path);
        }
    }
    return $url;
}

function photo(string $image): string
{
    return asset('images/catalog/' . $image . '.webp');
}

function money(int $price): string
{
    return number_format($price, 0, ',', '.') . ' ₫';
}

function icon(string $name, int $size = 22): string
{
    $paths = [
        'search'=>'<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/>',
        'bag'=>'<path d="M5 8h14l2 13H3L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
        'user'=>'<circle cx="12" cy="8" r="3.4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'down'=>'<path d="m6 9 6 6 6-6"/>',
        'right'=>'<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'filter'=>'<path d="M4 7h16M4 17h16"/><circle cx="9" cy="7" r="2" fill="white"/><circle cx="15" cy="17" r="2" fill="white"/>',
        'truck'=>'<path d="M2 5h13v12H2zm13 5h4l3 4v3h-7"/><circle cx="7" cy="18" r="2" fill="white"/><circle cx="18" cy="18" r="2" fill="white"/>',
        'shield'=>'<path d="M12 2 4 5v6c0 5 3 8 8 11 5-3 8-6 8-11V5z"/><path d="m8 12 3 3 5-6"/>',
        'return'=>'<path d="M6 8a8 8 0 1 1-1 9M3 4v6h6"/>',
        'headset'=>'<path d="M4 13v-2a8 8 0 1 1 16 0v5a5 5 0 0 1-5 5h-3"/><rect x="3" y="10" width="4" height="7" rx="1"/><rect x="17" y="10" width="4" height="7" rx="1"/>',
        'shuttle'=>'<path d="m4 16 3 4a3 3 0 0 0 5-3L20 7l-7-4-9 13Zm0 0 8 1m-2-2 7-10M7 15l7-11"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'close'=>'<path d="m6 6 12 12M18 6 6 18"/>',
        'camera'=>'<path d="M4 8a2 2 0 0 1 2-2h2l1.5-2h5L16 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/><circle cx="12" cy="13" r="3.5"/>',
        'chat'=>'<path d="M4 5h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 3v-3H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/>',
    ];
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? '').'</svg>';
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(Store\Helpers\Session::csrf()) . '">';
}

function catalogPhoto(?string $path, int $width = 0): string
{
    if ($path !== null) {
        if (preg_match('~\Ahttps://~i', $path) && filter_var($path, FILTER_VALIDATE_URL)) {
            return Store\Services\CloudinaryService::optimizeUrl($path, $width);
        }
        if (preg_match('~\A(?:assets/images|uploads/products)/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:avif|webp|jpe?g|png|gif)\z~iD', $path)) {
            return './' . $path;
        }
    }
    return asset('images/product-placeholder.svg');
}

function orderStatus(string $status): string
{
    return [
        'pending'=>'Chờ xác nhận', 'confirmed'=>'Đã xác nhận', 'processing'=>'Đang chuẩn bị',
        'shipped'=>'Đang giao', 'completed'=>'Đã hoàn thành', 'cancelled'=>'Đã hủy',
    ][$status] ?? $status;
}

function paymentStatus(string $status): string
{
    return ['pending'=>'Chờ thu tiền', 'succeeded'=>'Đã thu tiền', 'failed'=>'Thu tiền thất bại', 'cancelled'=>'Đã hủy'][$status] ?? $status;
}

function shipmentStatus(string $status): string
{
    return [
        'preparing'=>'Đang chuẩn bị', 'in_transit'=>'Đang vận chuyển', 'delivered'=>'Đã giao',
        'failed'=>'Giao thất bại', 'returned'=>'Đã hoàn hàng', 'cancelled'=>'Đã hủy',
    ][$status] ?? $status;
}

function storeDate(string $utc): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))
        ->format('d/m/Y H:i');
}
