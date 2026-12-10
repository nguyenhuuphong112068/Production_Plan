-- =====================================================================================
-- 10/12/2026 - Danh mục BTP phải được Scheduler phân xưởng [Chấp nhận] trước khi dùng.
--
-- Tạo mới / Cập nhật danh mục BTP -> approved = 0, gửi thông báo cho người có quyền
-- category_intermediate_approve cùng phân xưởng (user_management.deparment = deparment_code).
-- Người tạo / sửa không tự chấp nhận được (prepared_by_id). BTP chưa chấp nhận:
--   không chọn được khi tạo mã TP, không thêm lô vào kế hoạch, không Gửi kế hoạch có lô của BTP đó.
-- Lô đã gửi / đang sắp lịch không bị ảnh hưởng.
-- Danh mục đang có coi như đã chấp nhận (DEFAULT 1).
-- Code: App\Support\IntermediateApproval, IntermediateCategoryController::approve.
-- Chạy lại nhiều lần không sao.
-- =====================================================================================

DROP PROCEDURE IF EXISTS pms_add_ic_approval;
DELIMITER $$
CREATE PROCEDURE pms_add_ic_approval()
BEGIN
    DECLARE t VARCHAR(64);
    DECLARE done INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT 'intermediate_category' UNION ALL SELECT 'intermediate_category_history';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    OPEN cur;
    tables: LOOP
        FETCH cur INTO t;
        IF done = 1 THEN LEAVE tables; END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'prepared_by_id') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `prepared_by_id` BIGINT UNSIGNED NULL AFTER `prepared_by`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'approved') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `approved` TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepared_by_id`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'approved_by') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `approved_by` VARCHAR(255) NULL AFTER `approved`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'approved_at') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `approved_at` TIMESTAMP NULL AFTER `approved_by`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
    END LOOP;
    CLOSE cur;
END$$
DELIMITER ;

CALL pms_add_ic_approval();
DROP PROCEDURE IF EXISTS pms_add_ic_approval;

-- Quyền nút [Chấp nhận] (nhóm 3 - Danh Mục), cấp sẵn cho nhóm quyền Schedualer.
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

-- KIỂM TRA
SELECT `r`.`name` AS `nhom_quyen`, `p`.`name` AS `quyen`
  FROM `role_permission` `rp`
  JOIN `roles` `r` ON `r`.`id` = `rp`.`role_id`
  JOIN `permissions` `p` ON `p`.`id` = `rp`.`permission_id`
 WHERE `p`.`name` = 'category_intermediate_approve';
SELECT `approved`, COUNT(*) FROM `intermediate_category` GROUP BY `approved`;
