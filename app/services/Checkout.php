<?php

declare(strict_types=1);

namespace Store\Services;

use Store\Helpers\HttpError;
use Store\Models\Cart;
use Store\Models\Orders;
use Store\Models\Payments;
use Store\Models\Promotions;
use Store\Models\Shipping;
use Store\Models\Sql;

final class Checkout
{
    public function __construct(
        private readonly Sql $sql,
        private readonly Cart $cart,
        private readonly Shipping $shipping,
        private readonly Promotions $promotions,
        private readonly Payments $payments,
        private readonly Orders $orders,
    ) {
    }

    public function paymentMethods(bool $qrConfigured): array
    {
        $methods = $this->payments->activeMethods();
        if (!$qrConfigured) {
            unset($methods['bank_transfer']);
        }
        if (!self::localDemo()) {
            unset($methods['demo_qr']);
        }
        return $methods;
    }

    private static function localDemo(): bool
    {
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && !isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !isset($_SERVER['HTTP_FORWARDED']);
    }

    public function quote(?int $cart, int $user, array $address, int $method, string $coupon, bool $lock = false, string $paymentCode = 'cod', ?array $selectedIds = null): array
    {
        if ($paymentCode === 'demo_qr' && !self::localDemo()) {
            throw new HttpError(422, 'QR giả lập chỉ dùng trên localhost.');
        }
        $allLines = $this->cart->lines($cart, $lock);
        if ($selectedIds !== null) {
            $selectedMap = array_flip(array_map('intval', $selectedIds));
            $lines = array_values(array_filter(
                $allLines,
                static fn (array $line): bool => isset($selectedMap[(int) $line['variant_id']])
            ));
            $partial = count($lines) < count($allLines);
        } else {
            $lines = $allLines;
            $partial = false;
        }
        if (!Cart::ready($lines)) {
            throw new HttpError(409, 'Giỏ hàng trống hoặc có sản phẩm không đủ tồn kho.');
        }
        $subtotal = Cart::subtotal($lines);
        $options = $this->shipping->options($address, $subtotal, $lock);
        $shipping = $method ? ($options[$method] ?? null) : (reset($options) ?: null);
        if (!$shipping) {
            throw new HttpError(422, 'Chọn phương thức giao hàng khả dụng cho địa chỉ này.');
        }
        $fee = (int) $shipping['fee'];
        $discount = $this->promotions->coupon($coupon, $lines, $subtotal, $fee, $user, $lock);
        $payment = $this->payments->method($paymentCode, $lock);
        return [
            'cart'=>$cart, 'address'=>$address, 'shipping'=>$shipping,
            'lines'=>$lines, 'subtotal'=>$subtotal, 'fee'=>$fee, 'discount'=>$discount, 'payment'=>$payment,
            'partial'=>$partial, 'selected_ids'=>array_map(static fn (array $line): int => (int) $line['variant_id'], $lines),
            'total'=>Cart::add($subtotal, $fee) - ($discount['amount'] ?? 0),
        ];
    }

    public function place(array $user, array $address, int $method, string $coupon, string $note, string $key, string $expected, string $paymentCode = 'cod', ?array $selectedIds = null): string
    {
        $id = (int) $user['id'];
        return $this->sql->transaction(function () use ($user, $address, $method, $coupon, $note, $key, $expected, $paymentCode, $selectedIds, $id): string {
            $this->cart->lockUser($id);
            if ($number = $this->orders->replay($id, $key)) {
                return $number;
            }
            $cartId = $this->cart->active($id, null, true);
            if ($expected === '' || $cartId === null || $method === 0) {
                throw new HttpError(409, 'Hãy tính lại tổng tiền trước khi đặt hàng.');
            }
            $quote = $this->quote($cartId, $id, $address, $method, $coupon, true, $paymentCode, $selectedIds);
            if (!hash_equals($expected, self::fingerprint($quote, $note))) {
                throw new HttpError(409, 'Giỏ hàng, địa chỉ hoặc chi phí đã thay đổi. Hãy kiểm tra lại trước khi đặt hàng.');
            }
            if ($paymentCode === 'demo_qr') {
                $note = mb_substr('[QR GIẢ LẬP] ' . $note, 0, 500);
            }
            [$order, $number] = $this->orders->create($id, $user['email'], $cartId, $key, $quote, $note);
            if ($paymentCode === 'demo_qr') {
                if ($quote['total'] > 0) {
                    $this->sql->run("INSERT INTO payments
                        (order_id,method_id,method_name,idempotency_key,status,amount,succeeded_at,provider_reference)
                        VALUES (?,?,?,UNHEX(?),'succeeded',?,UTC_TIMESTAMP(6),?)",
                        [$order,$quote['payment']['id'],$quote['payment']['name'],hash('sha256','payment:'.$key),
                         $quote['total'],'DEMO-'.$number]);
                }
                return $number;
            }
            $this->payments->createPending($order, $quote['payment'], $quote['total'], $key);
            return $number;
        });
    }

    public function suggestions(array $lines, int $subtotal, int $fee, int $user): array
    {
        return $this->promotions->suggestions($lines, $subtotal, $fee, $user);
    }

    public function options(array $address, int $subtotal): array
    {
        return $this->shipping->options($address, $subtotal);
    }

    public static function fingerprint(array $quote, string $note): string
    {
        $snapshot = $quote;
        unset($snapshot['lines']);
        $snapshot['lines'] = array_map(static fn (array $row): array => array_intersect_key($row, array_flip([
            'variant_id', 'quantity', 'price', 'sku', 'name', 'display_name',
        ])), $quote['lines']);
        return hash('sha256', json_encode([$snapshot, $note], JSON_THROW_ON_ERROR));
    }
}
