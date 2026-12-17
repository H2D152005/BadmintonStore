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
        $readyIds = [];
        foreach ($lines as $line) {
            if (Cart::ready([$line])) {
                $readyIds[] = (int) $line['variant_id'];
            }
        }
        $stored = isset($_SESSION['cart_selected']) && is_array($_SESSION['cart_selected'])
            ? array_map('intval', $_SESSION['cart_selected'])
            : null;
        $selectedIds = $stored === null
            ? $readyIds
            : array_values(array_filter($readyIds, static fn (int $id): bool => in_array($id, $stored, true)));
        $selectedLines = array_values(array_filter(
            $lines,
            static fn (array $line): bool => in_array((int) $line['variant_id'], $selectedIds, true)
        ));
        return [
            'cartLines' => $lines,
            'subtotal' => Cart::subtotal($lines),
            'selectedIds' => $selectedIds,
            'selectedSubtotal' => Cart::subtotal($selectedLines),
            'selectedCount' => count($selectedLines),
            'readyCount' => count($readyIds),
            'cartReady' => $selectedLines !== [] && Cart::ready($selectedLines),
        ];
    }

    public function change(): never
    {
        Session::verifyCsrf();
        $action = Input::raw($_POST, 'action');
        if ($action === 'select') {
            $selected = self::selectedFromPost();
            $_SESSION['cart_selected'] = $selected;
            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
                Response::json(['ok' => true, 'selected' => $selected]);
            }
            Response::redirect('cart');
        }
        if ($action === 'checkout') {
            $selected = self::selectedFromPost();
            $lines = $this->cart->lines($this->active());
            $valid = [];
            foreach ($lines as $line) {
                $vid = (int) $line['variant_id'];
                if (in_array($vid, $selected, true) && Cart::ready([$line])) {
                    $valid[] = $vid;
                }
            }
            if (!$valid) {
                Session::flash('Chọn ít nhất một sản phẩm khả dụng để thanh toán.');
                Response::redirect('cart');
            }
            $_SESSION['cart_selected'] = $valid;
            Response::redirect('checkout');
        }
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
        if (isset($_SESSION['cart_selected']) && is_array($_SESSION['cart_selected'])) {
            $current = array_map('intval', $_SESSION['cart_selected']);
            if ($action === 'remove') {
                $_SESSION['cart_selected'] = array_values(array_filter($current, static fn (int $id): bool => $id !== $variant));
            } elseif (in_array($action, ['add', 'buy'], true) && !in_array($variant, $current, true)) {
                $current[] = $variant;
                $_SESSION['cart_selected'] = $current;
            }
        }
        if ($action === 'update' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            $cartId = $this->active();
            $updatedLine = $this->cart->lines($cartId, false, $variant)[0] ?? null;
            Response::json([
                'ok' => true,
                'quantity' => $updatedLine ? (int) $updatedLine['quantity'] : $quantity,
                'line_amount' => $updatedLine ? Cart::amount($updatedLine) : 0,
                'cart_count' => $this->cart->count($cartId),
            ]);
        }
        Session::flash(match ($action) {
            'remove' => 'Đã xóa sản phẩm khỏi giỏ.',
            'update' => 'Đã cập nhật giỏ hàng.',
            default => 'Đã thêm sản phẩm vào giỏ.',
        });
        Response::redirect($target);
    }

    private static function selectedFromPost(): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', Input::list($_POST, 'selected')),
            static fn (int $id): bool => $id > 0
        )));
    }
}
