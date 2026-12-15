<?php

declare(strict_types=1);

namespace Store\Models;

final class Shipping
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function options(array $address, int $subtotal, bool $lock = false): array
    {
        $province = $address['province_code'] ?? strtoupper($address['province']);
        if (!preg_match('/\A[A-Z0-9_-]{1,32}\z/iD', $province)) {
            $province = '*';
        }
        $rates = $this->sql->all("
            SELECT m.id, m.name, IF(r.free_from_subtotal IS NOT NULL AND ? >= r.free_from_subtotal, 0, r.fee) AS fee,
                r.estimated_min_days, r.estimated_max_days
            FROM shipping_rates r JOIN shipping_methods m ON m.id = r.method_id AND m.is_active = 1
            WHERE r.is_active = 1 AND r.zone_id = (
                SELECT a.zone_id FROM shipping_zone_areas a
                WHERE a.country_code = ? AND a.province_code IN (?, '*')
                ORDER BY (a.province_code = '*') LIMIT 1
            )
            ORDER BY fee, m.id
        " . ($lock ? ' FOR SHARE OF r, m' : ''), [$subtotal, $address['country_code'], $province]);
        return array_column($rates, null, 'id');
    }
}
