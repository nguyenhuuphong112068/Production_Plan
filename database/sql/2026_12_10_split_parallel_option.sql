-- Danh mục BTP: PC / THT tách 2 lần chạy SONG SONG hay NỐI TIẾP (user 10/12/2026). Chạy sau 2026_12_08_split_weighing.sql.
--   intermediate_category.prepering_parallel = 1: PC1, PC2 song song (THT chờ xong mọi lần PC); 0: PC1 → PC2 → THT.
--   intermediate_category.blending_parallel  = 1: THT1, THT2 song song (Định Hình chờ xong mọi lần THT); 0: THT1 → THT2 → ĐH.
-- Mặc định 1 (song song). Cân NL nhiều lần không có tuỳ chọn: khác phòng song song, cùng phòng xếp liên tục.
-- Chỉ có nghĩa khi công đoạn tick "2 lần". Lô đã Gửi được nối lại theo tuỳ chọn khi lưu danh mục (lô chưa chạy công đoạn đó).
-- Chạy lại nhiều lần không sao.

DROP PROCEDURE IF EXISTS pms_add_split_parallel;
DELIMITER $$
CREATE PROCEDURE pms_add_split_parallel()
BEGIN
    DECLARE t VARCHAR(64);
    DECLARE done INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT 'intermediate_category' UNION ALL SELECT 'intermediate_category_history';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    OPEN cur;
    tables: LOOP
        FETCH cur INTO t;
        IF done = 1 THEN LEAVE tables; END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'prepering_parallel') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `prepering_parallel` TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepering_names`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
        IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = 'blending_parallel') THEN
            SET @sql = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `blending_parallel` TINYINT(1) NOT NULL DEFAULT 1 AFTER `blending_names`');
            PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
        END IF;
    END LOOP;
    CLOSE cur;
END$$
DELIMITER ;

CALL pms_add_split_parallel();
DROP PROCEDURE IF EXISTS pms_add_split_parallel;

-- Kiểm tra: các BTP đang tách PC / THT
SELECT deparment_code, intermediate_code, prepering, prepering_parallel, blending, blending_parallel
FROM intermediate_category
WHERE prepering LIKE '%:%' OR blending LIKE '%:%';
