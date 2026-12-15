<?php

declare(strict_types=1);

namespace Store\Helpers;

use Store\Config\Environment;

final class VietQr
{
    private const ALLOWED_TEMPLATES = ['compact2', 'compact', 'qr_only', 'print'];

    private string $bankId;
    private string $accountNo;
    private string $accountName;
    private string $template;

    public function __construct(Environment $environment)
    {
        $this->bankId = trim($environment->get('VIETQR_BANK_ID'));
        $this->accountNo = trim($environment->get('VIETQR_ACCOUNT_NO'));
        $this->accountName = trim($environment->get('VIETQR_ACCOUNT_NAME'));
        $template = trim($environment->get('VIETQR_TEMPLATE', 'compact2'));
        $this->template = in_array($template, self::ALLOWED_TEMPLATES, true) ? $template : 'compact2';
    }

    public function isConfigured(): bool
    {
        return (bool) preg_match('/\A[A-Za-z0-9_-]{2,20}\z/D', $this->bankId)
            && (bool) preg_match('/\A[A-Za-z0-9]{4,30}\z/D', $this->accountNo);
    }

    public function details(int $amount, string $orderNumber): ?array
    {
        if (!$this->isConfigured() || $amount <= 0) {
            return null;
        }
        $query = [
            'amount' => (string) $amount,
            'addInfo' => $orderNumber,
        ];
        if ($this->accountName !== '') {
            $query['accountName'] = $this->accountName;
        }
        $url = sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?%s',
            rawurlencode($this->bankId),
            rawurlencode($this->accountNo),
            rawurlencode($this->template),
            http_build_query($query, '', '&', PHP_QUERY_RFC3986)
        );
        return [
            'bank_id' => $this->bankId,
            'account_no' => $this->accountNo,
            'account_name' => $this->accountName,
            'amount' => $amount,
            'description' => $orderNumber,
            'image_url' => $url,
        ];
    }
}

