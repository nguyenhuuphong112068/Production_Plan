-- =====================================================================================
-- 28/12/2026 - Danh Mục Thành Phẩm: ô "In Bao Bì" (print_packaging)
--
-- Đánh dấu sản phẩm phải in bao bì trước khi thực hiện ĐGSC (công đoạn phụ của ĐGSC).
-- Lô gửi sau ngày này của mã có đánh dấu sẽ sinh thêm dòng lịch In Bao Bì (stage_code 11, xem 2026_12_28_room_print_packaging.sql).
-- Mọi mã hiện có = 0 (chưa đánh dấu). Phiên bản lịch sử cũ để NULL (trước khi có ô này).
--
-- PHẢI chạy TRƯỚC khi đưa code mới lên, nếu không Thêm / Cập nhật danh mục thành phẩm sẽ báo lỗi thiếu cột.
-- Chạy lại nhiều lần không sao. Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
-- =====================================================================================

DROP PROCEDURE IF EXISTS pms_add_print_packaging;
DELIMITER $$
CREATE PROCEDURE pms_add_print_packaging()
BEGIN
    -- Bảng lịch sử thêm trước: ghi lịch sử là chép nguyên dòng danh mục, thiếu cột ở đây là lỗi
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'finished_product_category_history' AND COLUMN_NAME = 'print_packaging') THEN
        ALTER TABLE `finished_product_category_history`
            ADD COLUMN `print_packaging` TINYINT(1) NULL DEFAULT NULL AFTER `secondary_parkaging`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'finished_product_category' AND COLUMN_NAME = 'print_packaging') THEN
        ALTER TABLE `finished_product_category`
            ADD COLUMN `print_packaging` TINYINT(1) NOT NULL DEFAULT 0 AFTER `secondary_parkaging`;
    END IF;
END$$
DELIMITER ;

CALL pms_add_print_packaging();
DROP PROCEDURE IF EXISTS pms_add_print_packaging;

-- Kiểm tra
SHOW COLUMNS FROM `finished_product_category` LIKE 'print_packaging';
SHOW COLUMNS FROM `finished_product_category_history` LIKE 'print_packaging';
