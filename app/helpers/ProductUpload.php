<?php

declare(strict_types=1);

namespace Store\Helpers;

final class ProductUpload
{
    public static function store(array $file): string
    {
        $tmp = $file['tmp_name'] ?? null;
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
            !is_string($tmp) || !is_uploaded_file($tmp) || ($size = filesize($tmp)) === false ||
            $size < 1 || $size > 5 * 1024 * 1024) {
            throw new HttpError(422, 'Chọn tệp ảnh có dung lượng tối đa 5 MB.');
        }
        $image = @getimagesize($tmp);
        $extension = match ($image[2] ?? null) {
            IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp', default=>null,
        };
        if ($extension === null || $image[0] < 1 || $image[1] < 1 || $image[0] > 6000 || $image[1] > 6000) {
            throw new HttpError(422, 'Ảnh phải là JPEG, PNG hoặc WebP và tối đa 6.000 px mỗi cạnh.');
        }
        if (class_exists(\finfo::class)) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $expected = ['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$extension];
            if ($mime !== $expected) {
                throw new HttpError(422, 'Định dạng nội dung ảnh không hợp lệ.');
            }
        }
        $path = 'uploads/products/' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($tmp, self::absolute($path))) {
            throw new HttpError(503, 'Thư mục ảnh chưa ghi được.');
        }
        return $path;
    }

    public static function remove(string $path): void
    {
        if (preg_match('~\Auploads/products/[0-9a-f]{32}\.(?:jpg|png|webp)\z~D', $path) && is_file(self::absolute($path))) {
            @unlink(self::absolute($path));
        }
    }

    private static function absolute(string $path): string
    {
        return dirname(__DIR__, 2) . '/public/' . $path;
    }
}
