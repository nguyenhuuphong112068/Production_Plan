-- Danh mục BTP: cột Phân loại sản phẩm (user 10/12/2026). Nhãn ở App\Support\ProductGroup.
--   1 = PDE <= 1 | 2 = Kháng sinh | 3 = 1 < PDE <= 10 | 4 = Normal | 5 = Oncology + Hormone
--   Một BTP thuộc được NHIỀU nhóm: lưu danh sách mã nhóm tăng dần, ngăn bởi dấu phẩy (vd '2,5').
--   NULL = chưa phân loại (dữ liệu cũ).
-- Thêm vào cả intermediate_category_history (logHistory chép nguyên dòng).
-- Chạy lại nhiều lần không sao; nếu đã chạy bản cũ (cột TINYINT, 1 nhóm) thì đổi sang VARCHAR, giữ nguyên giá trị.

DROP PROCEDURE IF EXISTS pms_add_product_group;
DELIMITER $$
CREATE PROCEDURE pms_add_product_group()
BEGIN
    DECLARE t VARCHAR(64);
    DECLARE done INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT 'intermediate_category' UNION ALL SELECT 'intermediate_category_history';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    OPEN cur;
    tables: LOOP
        FETCH cur INTO t;
        IF done = 1 THEN LEAVE tables; END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'product_group') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `product_group` VARCHAR(20) NULL DEFAULT NULL AFTER `pharmacist_id`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        ELSEIF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'product_group' AND DATA_TYPE <> 'varchar') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` MODIFY COLUMN `product_group` VARCHAR(20) NULL DEFAULT NULL');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
    END LOOP;
    CLOSE cur;
END$$
DELIMITER ;

CALL pms_add_product_group();
DROP PROCEDURE IF EXISTS pms_add_product_group;

-- Kiểm tra
SELECT deparment_code, product_group, COUNT(*) AS so_btp FROM intermediate_category GROUP BY deparment_code, product_group;
