<?php

declare(strict_types=1);

function adminUrl(string $section = 'dashboard', array $query = []): string
{
    return e(route('admin', ['section'=>$section] + $query));
}

function adminStart(string $action, int $id = 0, bool $multipart = false, ?string $confirm = null): void
{
    echo '<form method="post"' . ($multipart ? ' enctype="multipart/form-data"' : '') .
        ($confirm !== null ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrfField() .
        '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">';
}

function adminField(string $label, string $name, mixed $value = '', string $type = 'text', array $options = [], bool $required = true): void
{
    $field = e($name);
    $caption = e($label);
    $must = $required ? ' required' : '';
    echo '<label class="admin-field"><span>' . $caption . '</span>';
    if ($type === 'select' || $type === 'multi') {
        echo '<select class="form-select" name="' . $field . ($type === 'multi' ? '[]" multiple size="5"' : '"') . $must . '>';
        foreach ($options as $key => $option) {
            $selected = in_array((string) $key, array_map('strval',(array) $value), true);
            echo '<option value="' . e((string) $key) . '"' . ($selected ? ' selected' : '') . '>' . e($option) . '</option>';
        }
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo '<textarea rows="3" class="form-control" name="' . $field . '"' . $must . '>' . e((string) $value) . '</textarea>';
    } elseif ($type === 'checkbox') {
        echo '<input class="form-check-input" name="' . $field . '" type="checkbox" value="1"' . ($value ? ' checked' : '') . '>';
    } else {
        $step = $type === 'number' ? ' step="any"' : '';
        $accept = $type === 'file' ? ' accept="image/jpeg,image/png,image/webp"' : '';
        echo '<input class="form-control" type="' . e($type) . '" name="' . $field . '" value="' . e((string) $value) . '"' . $must . $step . $accept . '>';
    }
    echo '</label>';
}

function adminDate(?string $date): string
{
    return $date ? (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d\TH:i') : '';
}

function adminTable(array $heads, array $rows): void
{
    echo '<div class="table-responsive"><table class="table admin-table"><thead><tr>';
    foreach ($heads as $head) {
        echo '<th scope="col">' . e($head) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>';
            if ($cell instanceof Closure) {
                $cell();
            } else {
                echo e((string) $cell);
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    if (!$rows) {
        echo '<tr><td colspan="' . count($heads) . '" class="text-secondary py-4">Chưa có bản ghi.</td></tr>';
    }
    echo '</tbody></table></div>';
}

function adminPager(string $section, int $page, bool $more, array $query = []): void
{
    if ($page > 1 || $more) {
        echo '<nav class="d-flex gap-2 mt-3" aria-label="Phân trang">';
        if ($page > 1) echo '<a class="btn btn-outline-primary" href="' . adminUrl($section, ['p'=>$page-1] + $query) . '">Trang trước</a>';
        if ($more) echo '<a class="btn btn-outline-primary" href="' . adminUrl($section, ['p'=>$page+1] + $query) . '">Trang sau</a>';
        echo '</nav>';
    }
}

function adminAddButton(string $section, int $id, string $label): void
{
    if ($id > 0) {
        echo '<a class="btn btn-primary" href="' . adminUrl($section, ['create' => 1]) . '">' . e($label) . '</a>';
        return;
    }
    echo '<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#admin-editor-modal">' . e($label) . '</button>';
}

function adminModalStart(string $title, bool $autoOpen = false, string $size = 'modal-xl', string $closeUrl = '', string $error = ''): void
{
    $auto = $autoOpen ? ' data-auto-open="true"' : '';
    $closeAttr = $closeUrl !== '' ? ' data-close-url="' . $closeUrl . '"' : '';
    echo '<div class="modal fade admin-modal" id="admin-editor-modal" tabindex="-1" aria-labelledby="admin-editor-title" aria-hidden="true" data-admin-modal' . $auto . $closeAttr . '>';
    echo '<div class="modal-dialog modal-dialog-scrollable ' . e($size) . '"><div class="modal-content">';
    echo '<div class="modal-header"><h2 class="modal-title h5 m-0" id="admin-editor-title">' . e($title) . '</h2>';
    echo '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>';
    echo '<div class="modal-body">';
    if ($error !== '') {
        echo '<p class="alert alert-danger" role="alert">' . e($error) . '</p>';
    }
}

function adminModalEnd(): void
{
    echo '</div></div></div></div>';
}
