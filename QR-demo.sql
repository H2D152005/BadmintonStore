USE badminton_store;
INSERT INTO payment_methods(code,name,is_active)
VALUES ('demo_qr','QR giả lập · Không thu tiền',1)
ON DUPLICATE KEY UPDATE is_active=1;
