-- =====================================================================================
-- 15/12/2026 - Lịch sử kế hoạch (plan_master_history) ghi thêm SỐ LÔ THỰC TẾ (actual_batch)
--
-- Sửa số lô thực tế ở trang Kế Hoạch Sản Xuất Tháng / Phản Hồi KHSX nay ghi 1 phiên bản lịch sử,
-- lý do "Cập nhật nhanh: Số lô thực tế (cũ -> mới)". Các phiên bản lịch sử khác cũng chép số lô thực tế
-- lúc đó, để modal Lịch Sử hiện đúng dòng "Số Lô Thực Tế".
-- Phiên bản cũ (trước 15/12/2026) để NULL: không biết số lô thực tế tại thời điểm đó.
--
-- Chạy lại nhiều lần không sao. Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
-- =====================================================================================

DROP PROCEDURE IF EXISTS pms_add_history_actual_batch;
DELIMITER $$
CREATE PROCEDURE pms_add_history_actual_batch()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'plan_master_history' AND COLUMN_NAME = 'actual_batch') THEN
        ALTER TABLE `plan_master_history` ADD COLUMN `actual_batch` VARCHAR(100) NULL DEFAULT NULL AFTER `batch`;
    END IF;
END$$
DELIMITER ;

CALL pms_add_history_actual_batch();
DROP PROCEDURE IF EXISTS pms_add_history_actual_batch;

-- Kiểm tra
SHOW COLUMNS FROM `plan_master_history` LIKE 'actual_batch';
