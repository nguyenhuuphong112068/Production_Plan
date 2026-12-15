-- =====================================================================================
-- Cập nhật DB server `pms` cho khớp DB pms (local, xampp) - 10/12/2026
-- CHỈ THÊM, KHÔNG XOÁ / KHÔNG ĐỔI kiểu cột nào.
--
-- So sánh cấu trúc file xuất C:\PMS\pms.sql (server MySQL 8.0.46, 09:40 UTC 10/12/2026)
-- với DB pms local (nạp phần cấu trúc vào DB tạm rồi so information_schema):
--   - Bảng: 141 = 141, không thiếu / thừa bảng nào.
--   - Chỉ mục, khóa duy nhất, khóa ngoại (20): giống hệt.
--   - Kiểu / NULL / mặc định của các cột chung: giống hệt (product_group đã là VARCHAR(20)).
--   - Cột thiếu trên server: 10 cột (dưới đây). Server không có cột nào mà local không có.
--     (room.receive_with_primary thêm ở local lúc 17:24, sau khi xuất file - gộp từ 2026_12_10_room_receive_with_primary.sql)
-- Dữ liệu đi kèm: server đã có công đoạn 10 ĐGTC, khu ĐGTC, liên kết ĐGSC → ĐGTC (34 dòng),
-- đã gỡ quyền Kế Hoạch Năm; CHỈ thiếu quyền category_intermediate_approve (mục 2) - cần cho
-- nút [Chấp nhận] của 4 cột approval.
--
-- CÁCH CHẠY (nên sao lưu DB trước):
--   mysql -u <user> -p pms < 2026_12_10_update_server_pms.sql
--   (hoặc phpMyAdmin > chọn DB pms > Nhập)
-- Chạy lại nhiều lần không sao: mọi câu đều kiểm tra trước khi thêm.
-- =====================================================================================

SET NAMES utf8mb4;

-- Thủ tục phụ: thêm cột nếu chưa có
DROP PROCEDURE IF EXISTS pms_add_col;
DELIMITER $$
CREATE PROCEDURE pms_add_col(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_def TEXT)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col) THEN
        SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
        PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

-- =====================================================================================
-- 1) CẤU TRÚC - 10 cột thiếu
-- =====================================================================================

-- 1.1) Chấp nhận danh mục BTP (10/12): tạo / sửa BTP -> chờ Scheduler cùng phân xưởng Chấp nhận.
--      Danh mục đang có coi như đã chấp nhận (DEFAULT 1).
CALL pms_add_col('intermediate_category', 'prepared_by_id', 'BIGINT UNSIGNED NULL AFTER `prepared_by`');
CALL pms_add_col('intermediate_category', 'approved',       'TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepared_by_id`');
CALL pms_add_col('intermediate_category', 'approved_by',    'VARCHAR(255) NULL AFTER `approved`');
CALL pms_add_col('intermediate_category', 'approved_at',    'TIMESTAMP NULL DEFAULT NULL AFTER `approved_by`');

CALL pms_add_col('intermediate_category_history', 'prepared_by_id', 'BIGINT UNSIGNED NULL AFTER `prepared_by`');
CALL pms_add_col('intermediate_category_history', 'approved',       'TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepared_by_id`');
CALL pms_add_col('intermediate_category_history', 'approved_by',    'VARCHAR(255) NULL AFTER `approved`');
CALL pms_add_col('intermediate_category_history', 'approved_at',    'TIMESTAMP NULL DEFAULT NULL AFTER `approved_by`');

-- 1.2) Kiểm soát tồn BTP: ngày NL/BB không được vi phạm (JSON, null = tất cả)
CALL pms_add_col('wip_control_settings', 'date_rules',
    'VARCHAR(255) NULL DEFAULT NULL COMMENT ''JSON các ngày NL/BB không được vi phạm, null = tất cả'' AFTER `bp_strategy`');

-- 1.3) Khu ĐGTC Nhận / Trả phòng THEO ĐGSC (10/12): 1 = khu ĐGTC đi theo phòng ĐGSC Online liên kết,
--      0 = khu tự Nhận / Trả phòng. Lần đầu thêm cột: bật cho các khu ĐGTC (stage_code 10) của PXV1,
--      phân xưởng khác tắt. Chạy lại thì giữ nguyên khai báo hiện có.
SET @rwp_new = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'room' AND COLUMN_NAME = 'receive_with_primary');
CALL pms_add_col('room', 'receive_with_primary', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `secondary_online`');
SET @sql = IF(@rwp_new,
    'UPDATE `room` SET `receive_with_primary` = 1 WHERE `stage_code` = 10 AND `deparment_code` = ''PXV1''',
    'SELECT ''room.receive_with_primary đã có - giữ nguyên'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

DROP PROCEDURE IF EXISTS pms_add_col;

-- =====================================================================================
-- 2) DỮ LIỆU ĐI KÈM - quyền nút [Chấp nhận] danh mục BTP (nhóm 3 - Danh Mục),
--    cấp sẵn cho nhóm quyền Schedualer. Chỉ thêm khi chưa có.
-- =====================================================================================
INSERT INTO `permissions` (`permission_group`, `name`, `display_name`, `description`, `created_at`, `updated_at`)
SELECT 3, 'category_intermediate_approve', 'Chấp nhận danh mục BTP',
       'Kiểm tra và Chấp nhận danh mục BTP mới tạo / vừa sửa của phân xưởng mình trước khi được sử dụng',
       NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'category_intermediate_approve');

INSERT INTO `role_permission` (`role_id`, `permission_id`)
SELECT `r`.`id`, `p`.`id`
  FROM `roles` `r`
  JOIN `permissions` `p` ON `p`.`name` = 'category_intermediate_approve'
 WHERE `r`.`name` = 'Schedualer'
   AND NOT EXISTS (SELECT 1 FROM `role_permission` `x` WHERE `x`.`role_id` = `r`.`id` AND `x`.`permission_id` = `p`.`id`);

-- =====================================================================================
-- KIỂM TRA: phải ra 1 dòng quyền gắn nhóm Schedualer + 10 dòng cột.
-- Đọc information_schema phải BỌC trong bảng con "(...) AS k": câu SELECT ... FROM information_schema.xxx
-- đứng riêng làm phpMyAdmin đổi DB đang dùng sang information_schema (câu CUỐI file thì đổi cho CẢ FILE
-- khi file dưới 50 câu) -> #1044 Access denied / #1109 Unknown table.
-- =====================================================================================
SELECT `r`.`name` AS `nhom_quyen`, `p`.`name` AS `quyen`
  FROM `role_permission` `rp`
  JOIN `roles` `r` ON `r`.`id` = `rp`.`role_id`
  JOIN `permissions` `p` ON `p`.`id` = `rp`.`permission_id`
 WHERE `p`.`name` = 'category_intermediate_approve';

SELECT `k`.* FROM (
    SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, ORDINAL_POSITION
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND ((TABLE_NAME IN ('intermediate_category', 'intermediate_category_history')
             AND COLUMN_NAME IN ('prepared_by_id', 'approved', 'approved_by', 'approved_at'))
         OR (TABLE_NAME = 'wip_control_settings' AND COLUMN_NAME = 'date_rules')
         OR (TABLE_NAME = 'room' AND COLUMN_NAME = 'receive_with_primary'))
) AS `k`
 ORDER BY `k`.`TABLE_NAME`, `k`.`ORDINAL_POSITION`;
