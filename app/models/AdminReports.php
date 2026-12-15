<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Middleware\Access;

final class AdminReports
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function data(Access $access, string $period): array
    {
        $metrics = [];
        $chart = $statuses = $recent = $top = $new = [];
        if ($access->allows('payments.manage')) {
            $metrics['Doanh thu thuần'] = \money((int) $this->sql->one(
                "SELECT (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='succeeded')
                 - (SELECT COALESCE(SUM(amount),0) FROM payment_refunds WHERE status='succeeded') AS total"
            )['total']);
            $chart = $this->series(
                "SELECT succeeded_at AS at_time, amount AS total FROM payments WHERE status='succeeded' AND succeeded_at >= ?
                 UNION ALL SELECT processed_at, -CAST(amount AS DECIMAL(20,0)) FROM payment_refunds
                 WHERE status='succeeded' AND processed_at >= ?", $period, 2
            );
        }
        if ($access->allows('orders.manage')) {
            $metrics['Tổng đơn hàng'] = $this->count('SELECT COUNT(*) AS total FROM orders');
            $statuses = $this->sql->all('SELECT status, COUNT(*) AS total FROM orders GROUP BY status ORDER BY total DESC');
            $recent = $this->sql->all('SELECT id, order_number, status, grand_total, created_at FROM orders ORDER BY id DESC LIMIT 8');
            $top = $this->sql->all("
                SELECT p.name, SUM(i.quantity) AS total FROM order_items i
                JOIN orders o ON o.id=i.order_id AND o.status='completed'
                JOIN product_variants v ON v.id=i.variant_id JOIN products p ON p.id=v.product_id
                GROUP BY p.id,p.name ORDER BY total DESC,p.id LIMIT 8
            ");
        }
        if ($access->allows('catalog.manage')) {
            $metrics['Tổng sản phẩm'] = $this->count("SELECT COUNT(*) AS total FROM products WHERE status<>'archived'");
        }
        if ($access->allows('customers.read') || $access->allows('users.roles.manage')) {
            $customers = " FROM users u JOIN user_roles ur ON ur.user_id=u.id
                          JOIN roles r ON r.id=ur.role_id AND r.code='customer'";
            $metrics['Tổng khách hàng'] = $this->count('SELECT COUNT(*) AS total' . $customers);
            $new = $this->series('SELECT u.created_at AS at_time, 1 AS total' . $customers . ' WHERE u.created_at >= ?', $period, 1);
        }
        return compact('metrics','chart','statuses','recent','top','new','period');
    }

    private function count(string $query): int
    {
        return (int) $this->sql->one($query)['total'];
    }

    private function series(string $query, string $period, int $bindings): array
    {
        [$sqlFormat,$phpFormat,$interval,$count] = match ($period) {
            'year'=>['%Y','Y','year',5],
            'month'=>['%Y-%m','Y-m','month',12],
            default=>['%Y-%m-%d','Y-m-d','day',30],
        };
        $today = new \DateTimeImmutable('today',new \DateTimeZone('Asia/Ho_Chi_Minh'));
        $current = match ($period) {
            'year'=>$today->modify('first day of January this year'),
            'month'=>$today->modify('first day of this month'),
            default=>$today,
        };
        $start = $current->modify('-' . ($count - 1) . ' ' . $interval);
        $from = $start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $values = $this->sql->run(
            "SELECT DATE_FORMAT(DATE_ADD(at_time, INTERVAL 7 HOUR), '$sqlFormat') AS label, SUM(total)
             FROM ($query) events GROUP BY label", array_fill(0,$bindings,$from)
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $points = [];
        for ($i = 0; $i < $count; $i++) {
            $label = $start->modify("+$i $interval")->format($phpFormat);
            $points[$label] = (int) ($values[$label] ?? 0);
        }
        return $points;
    }
}
