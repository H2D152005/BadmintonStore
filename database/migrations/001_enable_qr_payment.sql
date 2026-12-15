-- Kích hoạt phương thức chuyển khoản ngân hàng qua mã QR (VietQR) cho DB đã cài sẵn.
USE badminton_store;

UPDATE payment_methods
SET is_active = 1,
    name = 'Chuyển khoản ngân hàng (QR VietQR)'
WHERE code = 'bank_transfer';

