<?php

declare(strict_types=1);

namespace Store\Helpers;

use Store\Services\CloudinaryService;

final class ProductUpload
{
    public const MAX_BYTES = 4 * 1024 * 1024;

    /**
     * @return array{tmp: string, mime: string, extension: string}
     */
    public static function validate(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new HttpError(422, 'Ảnh vượt quá dung lượng cho phép (tối đa 4 MB).');
        }
        $tmp = $file['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp) ||
            ($size = filesize($tmp)) === false || $size < 1 || $size > self::MAX_BYTES) {
            throw new HttpError(422, 'Chọn tệp ảnh JPEG, PNG hoặc WebP có dung lượng tối đa 4 MB.');
        }

        $image = @getimagesize($tmp);
        $extension = match ($image[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };
        if ($extension === null || $image[0] < 1 || $image[1] < 1 || $image[0] > 6000 || $image[1] > 6000) {
            throw new HttpError(422, 'Ảnh phải là JPEG, PNG hoặc WebP và tối đa 6.000 px mỗi cạnh.');
        }

        $expected = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$extension];
        if (class_exists(\finfo::class)) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if ($mime !== $expected) {
                throw new HttpError(422, 'Định dạng nội dung ảnh không hợp lệ.');
            }
        }

        return ['tmp' => $tmp, 'mime' => $expected, 'extension' => $extension];
    }

    /**
     * @return array{file_path: string, cloudinary_public_id: ?string, storage_provider: string}
     */
    public static function store(array $file, ?CloudinaryService $cloudinary = null): array
    {
        $validated = self::validate($file);

        if ($cloudinary !== null && $cloudinary->isConfigured()) {
            $uploaded = $cloudinary->upload($validated['tmp'], $validated['mime'], $validated['extension']);
            return [
                'file_path' => $uploaded['secure_url'],
                'cloudinary_public_id' => $uploaded['public_id'],
                'storage_provider' => 'cloudinary',
            ];
        }

        if ($cloudinary !== null && $cloudinary->isVercel()) {
            $reason = $cloudinary->isPartiallyConfigured()
                ? 'Cấu hình Cloudinary trên Vercel chưa đầy đủ (cần cả CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET).'
                : 'Chưa cấu hình Cloudinary trên Vercel để tải ảnh trực tiếp.';
            throw new HttpError(422, $reason . ' Vui lòng cấu hình đủ biến môi trường hoặc nhập URL ảnh thủ công.');
        }

        $path = 'uploads/products/' . bin2hex(random_bytes(16)) . '.' . $validated['extension'];
        $target = self::absolute($path);
        $directory = dirname($target);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new HttpError(422, 'Máy chủ hiện không ghi được thư mục ảnh. Hãy nhập URL ảnh (https://...) thay thế.');
        }
        if (!is_writable($directory) || !@move_uploaded_file($validated['tmp'], $target)) {
            throw new HttpError(422, 'Thư mục ảnh chưa ghi được. Hãy kiểm tra quyền ghi hoặc nhập URL ảnh (https://...).');
        }
        return [
            'file_path' => $path,
            'cloudinary_public_id' => null,
            'storage_provider' => 'local',
        ];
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
