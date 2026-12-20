<?php

declare(strict_types=1);

namespace Store\Models;

use PDO;

final class Catalog
{
    private ?bool $variantColorCols = null;
    private ?bool $imageColorCol = null;

    public function __construct(private readonly PDO $db)
    {
    }

    public function categories(): array
    {
        return $this->rows('
            WITH RECURSIVE visible AS (
                SELECT id, parent_id, slug, name, image_path, sort_order FROM categories
                WHERE parent_id IS NULL AND is_active = 1
                UNION ALL
                SELECT c.id, c.parent_id, c.slug, c.name, c.image_path, c.sort_order
                FROM categories c JOIN visible v ON v.id = c.parent_id WHERE c.is_active = 1
            )
            SELECT * FROM visible ORDER BY parent_id IS NOT NULL, sort_order, id
        ');
    }

    public function navigationBrandPairs(): array
    {
        return $this->rows("
            SELECT DISTINCT p.category_id, b.slug, b.name
            FROM products p JOIN brands b ON b.id=p.brand_id
            WHERE b.is_active=1 AND p.status='active'
              AND (p.published_at IS NULL OR p.published_at<=UTC_TIMESTAMP(6))
              AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.is_active=1)
            ORDER BY b.name, b.slug
        ", []);
    }

    public function brands(array $categoryIds): array
    {
        if (!$categoryIds) {
            return [];
        }
        return array_column($this->rows("
            SELECT b.slug, b.name FROM brands b WHERE b.is_active = 1 AND EXISTS (
                SELECT 1 FROM products p
                WHERE p.brand_id = b.id AND p.status = 'active'
                  AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP(6))
                  AND p.category_id IN (" . self::slots($categoryIds) . ")
                  AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1)
            ) ORDER BY b.name
        ", $categoryIds), 'name', 'slug');
    }

    public function facets(array $categoryIds): array
    {
        if (!$categoryIds) {
            return [];
        }
        $rows = $this->rows('
            SELECT a.id, a.code, a.name, a.value_type, a.scope, a.unit, o.code AS option_code, o.label
            FROM attributes a
            JOIN (
                SELECT attribute_id, MIN(sort_order) AS position
                FROM category_attributes
                WHERE is_filterable = 1 AND category_id IN (' . self::slots($categoryIds) . ')
                GROUP BY attribute_id
            ) assigned ON assigned.attribute_id = a.id
            LEFT JOIN attribute_options o ON o.attribute_id = a.id
            WHERE a.value_type IN (\'choice\', \'multi_choice\', \'number\')
            ORDER BY assigned.position, a.id, o.sort_order, o.id
        ', $categoryIds);

        $facets = [];
        foreach ($rows as $row) {
            $key = 'attr_' . $row['code'];
            if (!isset($facets[$key])) {
                $facets[$key] = $row + ['options'=>[]];
            }
            if ($row['option_code'] !== null) {
                $facets[$key]['options'][$row['option_code']] = $row['label'];
            }
        }
        return $facets;
    }

    public function exactImageSlugs(string $binary): array
    {
        $hash = hash('sha256', $binary);
        $matches = [];
        $rows = $this->rows("
            SELECT p.slug, i.file_path FROM product_images i
            JOIN products p ON p.id = i.product_id
            JOIN brands b ON b.id = p.brand_id AND b.is_active = 1
            WHERE p.status = 'active' AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP(6))
              AND EXISTS (
                  SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1
                    AND (i.variant_id IS NULL OR i.variant_id = v.id)
              )
        ");
        $root = realpath(dirname(__DIR__, 2) . '/public');
        foreach ($rows as $row) {
            $path = $row['file_path'];
            if (!preg_match('~\A(?:assets/images|uploads/products)/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:webp|jpe?g|png)\z~iD', $path)) {
                continue;
            }
            $file = realpath($root . '/' . $path);
            if ($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) &&
                is_file($file) && filesize($file) === strlen($binary) && hash_file('sha256', $file) === $hash) {
                $matches[$row['slug']] = true;
            }
        }
        return array_keys($matches);
    }

    public function browse(array $categoryIds, array $criteria, int $requestedPage, int $size = 6): array
    {
        if (!$categoryIds) {
            return ['items'=>[], 'total'=>0, 'page'=>1, 'pages'=>1];
        }
        $from = '
            FROM products p
            JOIN brands b ON b.id = p.brand_id AND b.is_active = 1
            JOIN categories c ON c.id = p.category_id
            JOIN product_variants v ON v.product_id = p.id AND v.is_active = 1
            WHERE p.status = \'active\' AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP(6))
            AND p.category_id IN (' . self::slots($categoryIds) . ')';
        $params = $categoryIds;
        $scores = [];
        $rankParams = [];
        if ($criteria['query'] !== '') {
            $tokens = preg_split('/[\s,;.!?\/]+/u', trim($criteria['query']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $tokens = array_slice(array_values(array_unique($tokens)), 0, 6);
            if ($tokens) {
                $fullNeedle = '%' . strtr(trim($criteria['query']), ['!'=>'!!', '%'=>'!%', '_'=>'!_']) . '%';
                $scores[] = "CASE WHEN p.name LIKE ? ESCAPE '!' THEN 10 ELSE 0 END";
                $rankParams[] = $fullNeedle;
                $tokenParts = [];
                foreach ($tokens as $token) {
                    $needle = '%' . strtr($token, ['!'=>'!!', '%'=>'!%', '_'=>'!_']) . '%';
                    $scores[] = "CASE WHEN p.name LIKE ? ESCAPE '!' THEN 4 ELSE 0 END";
                    $scores[] = "CASE WHEN b.name LIKE ? ESCAPE '!' THEN 3 ELSE 0 END";
                    $scores[] = "CASE WHEN c.name LIKE ? ESCAPE '!' THEN 2 ELSE 0 END";
                    array_push($rankParams, $needle, $needle, $needle);
                    if (self::isAscii($token)) {
                        $scores[] = "CASE WHEN v.sku LIKE ? ESCAPE '!' THEN 5 ELSE 0 END";
                        $rankParams[] = $needle;
                        $tokenParts[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR v.display_name LIKE ? ESCAPE '!' OR p.summary LIKE ? ESCAPE '!' OR v.sku LIKE ? ESCAPE '!')";
                        array_push($params, $needle, $needle, $needle, $needle, $needle, $needle);
                    } else {
                        $tokenParts[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR v.display_name LIKE ? ESCAPE '!' OR p.summary LIKE ? ESCAPE '!')";
                        array_push($params, $needle, $needle, $needle, $needle, $needle);
                    }
                }
                $from .= ' AND (' . implode(' AND ', $tokenParts) . ')';
            }
        }
        if (!empty($criteria['slugs'])) {
            $from .= ' AND p.slug IN (' . self::slots($criteria['slugs']) . ')';
            array_push($params, ...$criteria['slugs']);
        }
        if (!empty($criteria['terms'])) {
            $termParts = [];
            foreach (array_slice($criteria['terms'], 0, 5) as $term) {
                $needle = '%' . strtr($term, ['!'=>'!!', '%'=>'!%', '_'=>'!_']) . '%';
                $scores[] = "CASE WHEN p.name LIKE ? ESCAPE '!' THEN 4 ELSE 0 END";
                $rankParams[] = $needle;
                if (self::isAscii($term)) {
                    $scores[] = "CASE WHEN v.sku LIKE ? ESCAPE '!' THEN 5 ELSE 0 END";
                    $rankParams[] = $needle;
                    $termParts[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!' OR v.sku LIKE ? ESCAPE '!')";
                    array_push($params, $needle, $needle, $needle);
                } else {
                    $termParts[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
                    array_push($params, $needle, $needle);
                }
            }
            $from .= ' AND (' . implode(' OR ', $termParts) . ')';
        }
        $rank = $scores ? implode(' + ', $scores) : '0';
        if ($criteria['brands']) {
            $from .= ' AND b.slug IN (' . self::slots($criteria['brands']) . ')';
            array_push($params, ...$criteria['brands']);
        }
        if ($criteria['sale']) {
            $from .= ' AND v.compare_at_price > v.price';
        }
        if (isset($criteria['except'])) {
            $from .= ' AND p.slug <> ?';
            $params[] = $criteria['except'];
        }
        if ($criteria['prices']) {
            $conditions = [];
            foreach ($criteria['prices'] as $price) {
                $conditions[] = match ($price) {
                    'under-1m' => 'v.price < 1000000',
                    '1m-2m' => '(v.price >= 1000000 AND v.price < 2000000)',
                    'over-2m' => 'v.price >= 2000000',
                };
            }
            $from .= ' AND (' . implode(' OR ', $conditions) . ')';
        }
        foreach ($criteria['attributes'] as $filter) {
            $variantScope = $filter['scope'] === 'variant';
            $relation = $variantScope ? 'f.variant_id = v.id' : 'f.product_id = p.id';
            $tablePrefix = $variantScope ? 'variant' : 'product';
            $assignment = 'JOIN category_attributes ca ON ca.attribute_id = f.attribute_id
                AND ca.category_id = p.category_id AND ca.is_filterable = 1';
            if ($filter['value_type'] === 'number') {
                $from .= " AND EXISTS (SELECT 1 FROM {$tablePrefix}_attribute_values f
                    $assignment
                    WHERE $relation AND f.attribute_id = ?
                    AND f.number_value BETWEEN CAST(? AS DECIMAL(12,3)) AND CAST(? AS DECIMAL(12,3)))";
                array_push($params, $filter['id'], $filter['min'] ?? '-999999999.999', $filter['max'] ?? '999999999.999');
            } else {
                $from .= " AND EXISTS (SELECT 1 FROM {$tablePrefix}_attribute_options f
                    $assignment
                    JOIN attribute_options o ON o.id = f.option_id
                    WHERE $relation AND f.attribute_id = ? AND o.code IN (" . self::slots($filter['values']) . '))';
                array_push($params, $filter['id'], ...$filter['values']);
            }
        }

        $total = (int) $this->rows('SELECT COUNT(DISTINCT p.id) AS total ' . $from, $params)[0]['total'];
        $pages = max(1, (int) ceil($total / $size));
        $page = min($requestedPage, $pages);
        $order = match ($criteria['sort']) {
            'asc' => 'price ASC, product_id DESC',
            'desc' => 'price DESC, product_id DESC',
            'new' => 'published_at DESC, product_id DESC',
            default => 'relevance DESC, featured_at DESC, published_at DESC, product_id DESC',
        };
        $items = $this->rows("
            WITH matching AS (
                SELECT p.id AS product_id, p.slug AS id, p.name, p.published_at, p.featured_at,
                    b.name AS brand, c.slug AS category, p.category_id, v.id AS variant_id, v.price,
                    COALESCE(v.compare_at_price, 0) AS old,
                    MAX($rank) OVER (PARTITION BY p.id) AS relevance,
                    MAX(v.price) OVER (PARTITION BY p.id) AS price_max,
                    ROW_NUMBER() OVER (PARTITION BY p.id ORDER BY v.price, v.id) AS position
                $from
            )
            SELECT id, name, brand, category, price, old, price_max,
                IF(featured_at IS NULL, '', 'Nổi bật') AS label,
                (SELECT i.file_path FROM product_images i WHERE i.product_id = matching.product_id
                 AND (i.variant_id IS NULL OR i.variant_id = matching.variant_id)
                 ORDER BY i.variant_id IS NOT NULL, i.sort_order, i.id LIMIT 1) AS image,
                (SELECT o.label FROM variant_attribute_options a
                 JOIN attributes t ON t.id = a.attribute_id AND t.code = 'racket_weight_class'
                 JOIN category_attributes ca ON ca.attribute_id = a.attribute_id AND ca.category_id = matching.category_id
                 JOIN attribute_options o ON o.id = a.option_id
                 WHERE a.variant_id = matching.variant_id LIMIT 1) AS weight
            FROM matching WHERE position = 1
            ORDER BY $order LIMIT ? OFFSET ?
        ", [...$rankParams, ...$params, $size, ($page - 1) * $size]);

        return ['items'=>$items, 'total'=>$total, 'page'=>$page, 'pages'=>$pages];
    }

    public function detail(string $slug, array $categoryIds): ?array
    {
        if (!$categoryIds || $slug === '') {
            return null;
        }
        $product = $this->rows('
            SELECT p.id AS product_id, p.slug AS id, p.name, p.summary, p.description, b.name AS brand,
                c.name AS category_name, c.slug AS category, p.category_id
            FROM products p
            JOIN brands b ON b.id = p.brand_id AND b.is_active = 1
            JOIN categories c ON c.id = p.category_id
            WHERE p.status = \'active\' AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP(6))
                AND p.slug = ? AND p.category_id IN (' . self::slots($categoryIds) . ')
        ', [$slug, ...$categoryIds])[0] ?? null;
        if ($product === null) {
            return null;
        }

        $variants = $this->sellableVariants([(int) $product['product_id']]);
        if (!$variants) {
            return null;
        }
        $variantIds = array_column($variants, 'id');
        if ($this->hasImageColorCol()) {
            $product['images'] = $this->rows(
                'SELECT pi.id, pi.variant_id, COALESCE(pi.color_name, pv.color_name) AS color_name, pi.file_path, pi.alt_text
                 FROM product_images pi
                 LEFT JOIN product_variants pv ON pv.id = pi.variant_id
                 WHERE pi.product_id = ?
                   AND (pi.variant_id IS NULL OR pi.variant_id IN (' . self::slots($variantIds) . '))
                 ORDER BY pi.variant_id IS NOT NULL, pi.sort_order, pi.id',
                [$product['product_id'], ...$variantIds]
            );
        } else {
            $product['images'] = $this->rows(
                'SELECT id, variant_id, NULL AS color_name, file_path, alt_text FROM product_images WHERE product_id = ?
                 AND (variant_id IS NULL OR variant_id IN (' . self::slots($variantIds) . '))
                 ORDER BY variant_id IS NOT NULL, sort_order, id',
                [$product['product_id'], ...$variantIds]
            );
        }
        $variantSpecs = $this->specifications('variant', $variantIds, (int) $product['category_id']);
        foreach ($variants as &$variant) {
            $variant['specs'] = $variantSpecs[$variant['id']] ?? [];
        }
        unset($variant);
        $product['variants'] = $variants;
        $product['specs'] = $this->specifications('product', [$product['product_id']], (int) $product['category_id'])[$product['product_id']] ?? [];
        return $product;
    }

    public function searchForChat(array $categoryIds, string $query, int $limit = 12): array
    {
        if (!$categoryIds) {
            return [];
        }
        $maxPrice = self::extractMaxPrice($query);
        $stopWords = [
            'tư', 'vấn', 'cho', 'người', 'mới', 'chơi', 'dưới', 'trên', 'từ', 'đến',
            'tầm', 'khoảng', 'giá', 'triệu', 'tr', 'đồng', 'vnd', 'có', 'những', 'mẫu',
            'nào', 'đang', 'còn', 'hàng', 'gợi', 'ý', 'muốn', 'tìm', 'mua', 'cần',
            'xem', 'với', 'và', 'hoặc', 'của', 'là', 'tốt', 'nhất', 'phù', 'hợp', 'một',
        ];
        $tokens = preg_split('/[\s,;.!?\/]+/u', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [];
        foreach ($tokens as $token) {
            if (mb_strlen($token) < 2 || in_array($token, $stopWords, true) || preg_match('/\A[0-9.,]+(?:k|tr|m)?\z/i', $token)) {
                continue;
            }
            $terms[] = $token;
            if (count($terms) >= 6) {
                break;
            }
        }

        $inStock = (bool) preg_match('/\bcòn hàng\b/iu', $query)
            && !preg_match('/\bkhông còn hàng\b/iu', $query);
        return $this->runChatQuery($categoryIds, $terms, $maxPrice, $inStock, $limit);
    }

    private function runChatQuery(array $categoryIds, array $terms, ?int $maxPrice, bool $inStock, int $limit): array
    {
        $where = '';
        $rank = '0';
        $rankParams = [];
        $params = $categoryIds;
        if ($terms) {
            $parts = [];
            foreach ($terms as $term) {
                $needle = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $rankParams[] = $needle;
                if (self::isAscii($term)) {
                    $parts[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR v.display_name LIKE ? ESCAPE '!' OR v.sku LIKE ? ESCAPE '!')";
                    array_push($params, $needle, $needle, $needle, $needle, $needle);
                } else {
                    $parts[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR v.display_name LIKE ? ESCAPE '!')";
                    array_push($params, $needle, $needle, $needle, $needle);
                }
            }
            $where .= ' AND (' . implode(' OR ', $parts) . ')';
            $rank = implode(' + ', array_fill(0, count($rankParams), "MAX(p.name LIKE ? ESCAPE '!')"));
        }
        if ($maxPrice !== null) {
            $where .= ' AND v.price <= ?';
            $params[] = $maxPrice;
        }

        $having = $inStock ? 'HAVING total_stock > 0' : '';
        return $this->rows("
            SELECT p.id AS product_id, p.slug, p.name, p.summary, b.name AS brand, c.name AS category_name,
                MIN(v.price) AS price_min, MAX(v.price) AS price_max, ($rank) AS relevance,
                COALESCE(SUM((SELECT COALESCE(SUM(s.on_hand - s.reserved), 0) FROM stock_levels s
                    JOIN warehouses w ON w.id = s.warehouse_id AND w.is_active = 1 WHERE s.variant_id = v.id)), 0) AS total_stock,
                (SELECT i.file_path FROM product_images i WHERE i.product_id = p.id
                 ORDER BY i.variant_id IS NOT NULL, i.sort_order, i.id LIMIT 1) AS image
            FROM products p
            JOIN brands b ON b.id = p.brand_id AND b.is_active = 1
            JOIN categories c ON c.id = p.category_id
            JOIN product_variants v ON v.product_id = p.id AND v.is_active = 1
            WHERE p.status = 'active' AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP(6))
                AND p.category_id IN (" . self::slots($categoryIds) . ")
                $where
            GROUP BY p.id, p.slug, p.name, p.summary, b.name, c.name, p.featured_at, p.published_at
            $having
            ORDER BY relevance DESC, (total_stock > 0) DESC, p.featured_at DESC, p.published_at DESC, p.id DESC
            LIMIT ?
        ", [...$rankParams, ...$params, $limit]);
    }

    private static function extractMaxPrice(string $query): ?int
    {
        if (preg_match('/(?:dưới|tối đa|<=|<|tầm|khoảng)\s*([0-9]{1,9}(?:[.,][0-9]{1,3})?)\s*(triệu|tr|củ|nghìn|ngàn|k)\b/iu', $query, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $unit = mb_strtolower($m[2]);
            $mult = in_array($unit, ['k', 'nghìn', 'ngàn'], true) ? 1000 : 1000000;
            $val = (int) round($num * $mult);
            return $val > 0 ? $val : null;
        }
        return null;
    }

    private static function isAscii(string $value): bool
    {
        return (bool) preg_match('/\A[\x20-\x7E]+\z/', $value);
    }

    private function sellableVariants(array $productIds): array
    {
        $extraCols = $this->hasVariantColorCols()
            ? 'v.color_name, v.color_hex, v.size_label,'
            : 'NULL AS color_name, NULL AS color_hex, NULL AS size_label,';
        return $this->rows("
            SELECT v.id, v.product_id, v.sku, v.display_name, $extraCols v.price, v.compare_at_price,
                COALESCE((SELECT SUM(s.on_hand - s.reserved) FROM stock_levels s
                    JOIN warehouses w ON w.id = s.warehouse_id AND w.is_active = 1
                    WHERE s.variant_id = v.id), 0) AS stock
            FROM product_variants v
            WHERE v.is_active = 1 AND v.product_id IN (" . self::slots($productIds) . ')
            ORDER BY v.sort_order, v.id
        ', $productIds);
    }

    private function hasVariantColorCols(): bool
    {
        if ($this->variantColorCols !== null) {
            return $this->variantColorCols;
        }
        $rows = $this->rows(
            "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants' AND COLUMN_NAME = 'color_name' LIMIT 1"
        );
        return $this->variantColorCols = ($rows !== []);
    }

    private function hasImageColorCol(): bool
    {
        if ($this->imageColorCol !== null) {
            return $this->imageColorCol;
        }
        $rows = $this->rows(
            "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_images' AND COLUMN_NAME = 'color_name' LIMIT 1"
        );
        return $this->imageColorCol = ($rows !== []);
    }

    private function specifications(string $scope, array $ids, int $categoryId): array
    {
        $entity = $scope === 'variant' ? 'variant' : 'product';
        $slots = self::slots($ids);
        $rows = $this->rows("
            SELECT f.{$entity}_id AS entity_id, a.name, a.code, a.unit, o.label AS spec_value
            FROM {$entity}_attribute_options f
            JOIN attributes a ON a.id = f.attribute_id
            JOIN attribute_options o ON o.id = f.option_id
            LEFT JOIN category_attributes ca ON ca.attribute_id = a.id AND ca.category_id = ?
            WHERE f.{$entity}_id IN ($slots)
            UNION ALL
            SELECT f.{$entity}_id, a.name, a.code, a.unit, COALESCE(f.text_value, CAST(f.number_value AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_0900_ai_ci)
            FROM {$entity}_attribute_values f JOIN attributes a ON a.id = f.attribute_id
            LEFT JOIN category_attributes ca ON ca.attribute_id = a.id AND ca.category_id = ?
            WHERE f.{$entity}_id IN ($slots)
            ORDER BY code, spec_value
        ", [$categoryId, ...$ids, $categoryId, ...$ids]);
        $specs = [];
        foreach ($rows as $row) {
            $value = $row['spec_value'];
            if ($row['unit'] !== null) {
                $value = rtrim(rtrim($value, '0'), '.') . ' ' . $row['unit'];
            }
            $specs[$row['entity_id']][$row['name']][] = $value;
        }
        if ($scope === 'product' && $ids) {
            $hasCustom = $this->rows(
                "SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_custom_attributes' LIMIT 1"
            );
            if ($hasCustom) {
                $customRows = $this->rows(
                    "SELECT product_id, name, value_text FROM product_custom_attributes WHERE product_id IN ($slots) ORDER BY sort_order, id",
                    $ids
                );
                foreach ($customRows as $row) {
                    $specs[$row['product_id']][$row['name']][] = $row['value_text'];
                }
            }
        }
        return $specs;
    }

    private function rows(string $query, array $parameters = []): array
    {
        $statement = $this->db->prepare($query);
        foreach ($parameters as $index => $parameter) {
            $statement->bindValue($index + 1, $parameter, is_int($parameter) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();
        return $statement->fetchAll();
    }

    private static function slots(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
