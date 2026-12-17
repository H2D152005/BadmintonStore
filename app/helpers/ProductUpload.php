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
        $target = self::absolute($path);
        $directory = dirname($target);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new HttpError(422, 'Máy chủ hiện không ghi được thư mục ảnh (hệ thống chỉ đọc). Hãy nhập URL ảnh (https://...) thay thế.');
        }
        if (!is_writable($directory) || !@move_uploaded_file($tmp, $target)) {
            throw new HttpError(422, 'Thư mục ảnh chưa ghi được. Nếu đang chạy trên Vercel, hãy nhập URL ảnh (https://...) thay vì tải tệp trực tiếp.');
        }
        return $path;
    }

    public static function validateUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 500) {
            throw new HttpError(422, 'Đường dẫn ảnh không được vượt quá 500 ký tự.');
        }
        if (preg_match('~\A(?:assets/images|uploads/products)/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:avif|webp|jpe?g|png|gif)\z~iD', $url)) {
            return $url;
        }
        if (preg_match('~\Ahttps://~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        throw new HttpError(422, 'URL ảnh phải bắt đầu bằng https:// hoặc là đường dẫn hợp lệ trong assets/images/.');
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
