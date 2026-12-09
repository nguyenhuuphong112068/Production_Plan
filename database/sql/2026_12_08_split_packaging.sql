-- Tách Đóng gói (08/12/2026): ĐGSC = stage_code 7, ĐGTC = stage_code 10 (8 BT, 9 Sự kiện khác giữ nguyên).
-- Không đổi cấu trúc bảng: finished_product_category.secondary_parkaging, stage_plan.stage_code đã có sẵn.
-- Chạy lại nhiều lần không sao (các câu đều có điều kiện).

-- 1) Danh mục TP: Gửi kế hoạch sinh dòng _10 theo secondary_parkaging = 1.
--    Form Tạo mới cũ luôn ghi secondary_parkaging = 0 nên nhiều mã có ĐGSC mà thiếu ĐGTC
--    (server 08/12: 188 mã hiện hành + 7 mã hết hiệu lực). Mã có ĐGSC thì bật ĐGTC.
--    Mã nào chỉ làm ĐGTC: sau khi chạy, vào Danh mục Thành phẩm bỏ tick ĐGSC.

-- Xem trước
SELECT active, COUNT(*) AS so_ma_thieu_dgtc
FROM finished_product_category
WHERE primary_parkaging = 1 AND secondary_parkaging = 0
GROUP BY active;

UPDATE finished_product_category
SET secondary_parkaging = 1
WHERE primary_parkaging = 1 AND secondary_parkaging = 0;

-- 2) Bảng công đoạn: đổi tên 7 và thêm 10 (dùng cho chọn công đoạn của phòng, Cảnh báo nguồn NL).
UPDATE stages SET name = 'ĐGSC', updated_at = NOW() WHERE code = 7;

INSERT INTO stages (code, name, create_by, created_at, updated_at)
SELECT 10, 'ĐGTC', 'System', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM stages WHERE code = 10);
