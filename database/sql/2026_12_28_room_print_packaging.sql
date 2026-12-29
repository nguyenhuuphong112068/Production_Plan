-- =====================================================================================
-- 28/12/2026 - Công đoạn In Bao Bì (stage_code 11): cờ "Phòng in BB" ở Dữ Liệu Gốc › Phòng Sản Xuất
--
-- room.print_packaging = 1: phòng ĐGSC khai được định mức In Bao Bì và nhận lô in. Mọi phòng hiện có = 0,
-- người dùng tự gắn cờ sau. room_history thêm cùng cột để lịch sử phòng ghi được.
--
-- PHẢI chạy TRƯỚC khi đưa code mới lên (cùng file 2026_12_28_product_print_packaging.sql), nếu không trang Gantt,
-- Định mức và Thêm / Cập nhật phòng sẽ báo lỗi thiếu cột.
-- Chạy lại nhiều lần không sao. Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
-- =====================================================================================

DROP PROCEDURE IF EXISTS pms_add_room_print_packaging;
DELIMITER $$
CREATE PROCEDURE pms_add_room_print_packaging()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'room_history' AND COLUMN_NAME = 'print_packaging') THEN
        ALTER TABLE `room_history`
            ADD COLUMN `print_packaging` TINYINT(1) NULL DEFAULT NULL AFTER `max_parallel`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'room' AND COLUMN_NAME = 'print_packaging') THEN
        ALTER TABLE `room`
            ADD COLUMN `print_packaging` TINYINT(1) NOT NULL DEFAULT 0 AFTER `receive_with_primary`;
    END IF;
END$$
DELIMITER ;

CALL pms_add_room_print_packaging();
DROP PROCEDURE IF EXISTS pms_add_room_print_packaging;

-- Kiểm tra
SHOW COLUMNS FROM `room` LIKE 'print_packaging';
SHOW COLUMNS FROM `room_history` LIKE 'print_packaging';
