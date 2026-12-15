<?php

declare(strict_types=1);

namespace Store\Controllers;

use Store\Helpers\HttpError;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Models\Cart;

final class CartController
{
    public function __construct(private readonly Cart $cart, private readonly ?int $userId)
    {
    }

    public function active(): ?int
    {
        return $this->cart->active($this->userId, $this->userId === null ? ($_SESSION['guest_cart'] ?? null) : null);
    }

    public function merge(): void
    {
        if ($this->userId !== null && isset($_SESSION['guest_cart'])) {
            $this->cart->mergeGuest($this->userId, $_SESSION['guest_cart']);
            unset($_SESSION['guest_cart']);
        }
    }

    public function display(): array
    {
        $lines = $this->cart->lines($this->active());
        return ['cartLines'=>$lines, 'subtotal'=>Cart::subtotal($lines), 'cartReady'=>Cart::ready($lines)];
    }

    public function change(): never
    {
        Session::verifyCsrf();
        $action = Input::raw($_POST, 'action');
        $variant = Input::integer($_POST, 'variant');
        $quantity = Input::integer($_POST, 'quantity');
        if (!in_array($action, ['add','buy','update','remove'], true) || !$variant ||
            ($action !== 'remove' && ($quantity < 1 || $quantity > 9999))) {
            throw new HttpError(422, 'Kiểm tra phiên bản và số lượng.');
        }
        if ($action === 'buy') {
            $target = 'checkout';
        } else {
            $target = 'cart';
        }
        if ($this->userId === null && in_array($action, ['add','buy'], true)) {
            $_SESSION['guest_cart'] ??= bin2hex(random_bytes(32));
        }
        $this->cart->change($this->userId, $_SESSION['guest_cart'] ?? null, $variant, $action === 'buy' ? 'add' : $action, $quantity);
        Session::flash(match ($action) {
            'remove' => 'Đã xóa sản phẩm khỏi giỏ.',
            'update' => 'Đã cập nhật giỏ hàng.',
            default => 'Đã thêm sản phẩm vào giỏ.',
        });
        Response::redirect($target);
    }
}
