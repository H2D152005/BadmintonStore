<?php

declare(strict_types=1);

namespace Store\Helpers;

final class AdminInput
{
    public function __construct(private readonly array $data)
    {
    }

    public function text(string $key, int $size, bool $required = true, bool $multiline = false): string
    {
        $value = trim(Input::raw($this->data, $key));
        $controls = $multiline ? '\x00-\x08\x0B\x0C\x0E-\x1F\x7F' : '\x00-\x1F\x7F';
        if (($required && $value === '') || strlen($value) > $size * 4 ||
            !preg_match('/\A[^' . $controls . ']{0,' . $size . '}\z/uD', $value) ||
            (isset($this->data[$key]) && !is_string($this->data[$key]))) {
            throw new HttpError(422, 'Kiểm tra lại trường ' . $key . '.');
        }
        return $value;
    }

    public function code(string $key, int $size): string
    {
        $value = $this->text($key, $size);
        if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]*\z/D', $value)) {
            throw new HttpError(422, 'Mã chỉ gồm chữ Latin, chữ số, gạch nối hoặc gạch dưới.');
        }
        return $value;
    }

    public function number(string $key, int $minimum = 1, int $maximum = PHP_INT_MAX, bool $optional = false): ?int
    {
        $value = $this->text($key, 20, !$optional);
        if ($value === '' && $optional) {
            return null;
        }
        $result = filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>$minimum,'max_range'=>$maximum]]);
        if ($result === false) {
            throw new HttpError(422, 'Giá trị số không hợp lệ ở trường ' . $key . '.');
        }
        return $result;
    }

    public function pick(string $key, array $allowed): string
    {
        $value = $this->text($key, 64);
        if (!in_array($value, $allowed, true)) {
            throw new HttpError(422, 'Lựa chọn không hợp lệ.');
        }
        return $value;
    }

    public function password(string $key): string
    {
        return Input::password($this->data, $key);
    }

    public function checked(string $key): int
    {
        return Input::raw($this->data, $key) === '1' ? 1 : 0;
    }

    public function list(string $key): array
    {
        $values = $this->data[$key] ?? [];
        if (!is_array($values) || count($values) > 500) {
            throw new HttpError(422, 'Danh sách lựa chọn không hợp lệ.');
        }
        $ids = [];
        foreach ($values as $value) {
            if (!is_string($value) || ($id = filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])) === false) {
                throw new HttpError(422, 'Danh sách lựa chọn không hợp lệ.');
            }
            $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    public function time(string $key, bool $optional = false): ?string
    {
        $value = $this->text($key, 16, !$optional);
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new \DateTimeZone('Asia/Ho_Chi_Minh'));
        if (!$date || $date->format('Y-m-d\TH:i') !== $value || (int) $date->format('Y') < 1001) {
            throw new HttpError(422, 'Ngày giờ không hợp lệ.');
        }
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
