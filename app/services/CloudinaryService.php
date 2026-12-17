<?php

declare(strict_types=1);

namespace Store\Services;

use CURLFile;
use Store\Config\Environment;
use Store\Helpers\HttpError;

final class CloudinaryService
{
    public const FOLDER = 'BadmintonStore/products';

    private string $cloudName;
    private string $apiKey;
    private string $apiSecret;

    public function __construct(private readonly Environment $environment)
    {
        $this->cloudName = trim($this->environment->get('CLOUDINARY_CLOUD_NAME'));
        $this->apiKey = trim($this->environment->get('CLOUDINARY_API_KEY'));
        $this->apiSecret = trim($this->environment->get('CLOUDINARY_API_SECRET'));
    }

    public function isConfigured(): bool
    {
        return $this->cloudName !== ''
            && $this->apiKey !== ''
            && $this->apiSecret !== ''
            && function_exists('curl_init');
    }

    public function isPartiallyConfigured(): bool
    {
        $count = (int) ($this->cloudName !== '') + (int) ($this->apiKey !== '') + (int) ($this->apiSecret !== '');
        return $count > 0 && $count < 3;
    }

    public function isVercel(): bool
    {
        return getenv('VERCEL') !== false
            || getenv('VERCEL_ENV') !== false
            || $this->environment->get('VERCEL') !== ''
            || $this->environment->get('VERCEL_ENV') !== '';
    }

    /**
     * @return array{secure_url: string, public_id: string}
     */
    public function upload(string $tmpFile, string $mimeType, string $extension): array
    {
        if (!$this->isConfigured()) {
            throw new HttpError(422, 'Chưa cấu hình đầy đủ Cloudinary trên máy chủ.');
        }
        if (!preg_match('/\A[a-zA-Z0-9_-]{1,100}\z/D', $this->cloudName)) {
            throw new HttpError(422, 'Tên Cloud Cloudinary không hợp lệ.');
        }

        $timestamp = time();
        $publicId = bin2hex(random_bytes(16));
        $params = [
            'folder' => self::FOLDER,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        $signature = $this->sign($params);

        $url = sprintf('https://api.cloudinary.com/v1_1/%s/image/upload', rawurlencode($this->cloudName));
        $postFields = [
            'file' => new CURLFile($tmpFile, $mimeType, $publicId . '.' . $extension),
            'api_key' => $this->apiKey,
            'timestamp' => (string) $timestamp,
            'folder' => self::FOLDER,
            'public_id' => $publicId,
            'signature' => $signature,
        ];

        $response = $this->postMultipart($url, $postFields);
        $secureUrl = $response['secure_url'] ?? null;
        $returnedPublicId = $response['public_id'] ?? null;
        if (!is_string($secureUrl) || !str_starts_with($secureUrl, 'https://') || !is_string($returnedPublicId) || $returnedPublicId === '') {
            error_log('Badminton Store: Cloudinary upload response missing secure_url or public_id');
            throw new HttpError(502, 'Không nhận được đường dẫn ảnh hợp lệ từ Cloudinary.');
        }

        return [
            'secure_url' => $secureUrl,
            'public_id' => $returnedPublicId,
        ];
    }

    public function destroy(string $publicId): bool
    {
        if (!$this->isConfigured() || $publicId === '' || !preg_match('/\A[a-zA-Z0-9_\/-]{1,255}\z/D', $publicId)) {
            return false;
        }
        if (!preg_match('/\A[a-zA-Z0-9_-]{1,100}\z/D', $this->cloudName)) {
            return false;
        }

        $timestamp = time();
        $params = [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        $signature = $this->sign($params);

        $url = sprintf('https://api.cloudinary.com/v1_1/%s/image/destroy', rawurlencode($this->cloudName));
        $postFields = [
            'public_id' => $publicId,
            'api_key' => $this->apiKey,
            'timestamp' => (string) $timestamp,
            'signature' => $signature,
        ];

        try {
            $response = $this->postMultipart($url, $postFields);
            return in_array($response['result'] ?? '', ['ok', 'not found'], true);
        } catch (\Throwable) {
            error_log('Badminton Store: Cloudinary destroy failed');
            return false;
        }
    }

    public function sign(array $params): string
    {
        ksort($params);
        $parts = [];
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $parts[] = $key . '=' . $value;
        }
        return sha1(implode('&', $parts) . $this->apiSecret);
    }

    public static function optimizeUrl(string $url, int $width = 0): string
    {
        if (!preg_match('~\A(https://res\.cloudinary\.com/[a-zA-Z0-9_-]+/image/upload/)(.+)\z~', $url, $m)) {
            return $url;
        }
        $prefix = $m[1];
        $rest = $m[2];
        $transform = 'f_auto,q_auto';
        if ($width > 0) {
            $transform .= ',w_' . $width . ',c_limit';
        }
        if (str_starts_with($rest, $transform . '/')) {
            return $url;
        }
        if (preg_match('~\A(?:f_auto|q_auto|w_\d+|c_[a-z]+)(?:,(?:f_auto|q_auto|w_\d+|c_[a-z]+))*/(.+)\z~', $rest, $inner)) {
            $rest = $inner[1];
        }
        return $prefix . $transform . '/' . $rest;
    }

    private function postMultipart(string $url, array $postFields): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new HttpError(502, 'Không thể khởi tạo kết nối đến Cloudinary.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_POSTFIELDS => $postFields,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        if ($raw === false || $curlErrno !== 0) {
            error_log('Badminton Store: Cloudinary cURL error ' . $curlErrno);
            throw new HttpError(502, 'Không thể kết nối tới Cloudinary. Vui lòng thử lại sau.');
        }

        $decoded = json_decode($raw, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            error_log('Badminton Store: Cloudinary HTTP ' . $status);
            $message = match (true) {
                $status === 401 || $status === 403 => 'Xác thực Cloudinary thất bại. Kiểm tra lại CLOUDINARY_API_KEY và CLOUDINARY_API_SECRET.',
                $status === 400 => 'Tệp ảnh hoặc yêu cầu tải lên Cloudinary không hợp lệ.',
                default => 'Tải ảnh lên Cloudinary thất bại. Vui lòng thử lại sau.',
            };
            throw new HttpError(422, $message);
        }

        return $decoded;
    }
}

