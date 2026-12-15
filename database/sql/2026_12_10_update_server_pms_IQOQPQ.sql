-- =====================================================================================
-- Cập nhật DB server pms_IQOQPQ cho khớp DB pms (local) - 10/12/2026
--
-- So sánh cấu trúc file xuất pms_IQOQPQ.sql (server, 07:42 10/12/2026) với pms local:
--   - Bảng: chỉ server có thêm 3 bảng sao lưu bk_20261106_* (giữ nguyên, không xoá).
--   - Cột thiếu trên server (24 cột) + khóa duy nhất của quota thiếu weigh_index.
--   - Kiểu cột / chỉ mục / khóa ngoại khác: không có.
-- Server cũng chưa có các thay đổi dữ liệu đi kèm (công đoạn 10 ĐGTC, khu ĐGTC, liên kết
-- ĐGSC → ĐGTC, quyền Chấp nhận danh mục BTP, gỡ quyền Kế Hoạch Năm) nên gộp luôn vào đây.
--
-- Gộp từ các file trong database/sql (theo thứ tự):
--   2026_12_08_split_weighing, 2026_12_08_split_packaging, 2026_12_09_dgtc_rooms_and_links,
--   2026_12_09_remove_annual_plan_permission, 2026_12_10_room_secondary_online,
--   2026_12_10_split_parallel_option, 2026_12_10_intermediate_category_approval.
-- KHÔNG gồm 2026_12_10_clone_dgsc_to_dgtc_stage_plan (đã có file undo).
--
-- CÁCH CHẠY (nên sao lưu DB trước):
--   mysql -u <user> -p pms_IQOQPQ < 2026_12_10_update_server_pms_IQOQPQ.sql
--   (hoặc phpMyAdmin > chọn DB pms_IQOQPQ > Nhập)
-- Chạy lại nhiều lần không sao: mọi câu đều kiểm tra trước khi thêm / sửa.
-- =====================================================================================

SET NAMES utf8mb4;

-- -------------------------------------------------------------------------------------
-- Thủ tục phụ: thêm cột nếu chưa có
-- -------------------------------------------------------------------------------------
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
-- PHẦN 1 - CẤU TRÚC
-- =====================================================================================

-- 1.1) 08/12 - Cân NL / PC / THT nhiều lần: tên từng lần, cách nhau "|"
CALL pms_add_col('intermediate_category',         'weight_1_names',  'VARCHAR(255) NULL AFTER `weight_1`');
CALL pms_add_col('intermediate_category_history', 'weight_1_names',  'VARCHAR(255) NULL AFTER `weight_1`');
CALL pms_add_col('intermediate_category',         'prepering_names', 'VARCHAR(255) NULL AFTER `prepering`');
CALL pms_add_col('intermediate_category_history', 'prepering_names', 'VARCHAR(255) NULL AFTER `prepering`');
CALL pms_add_col('intermediate_category',         'blending_names',  'VARCHAR(255) NULL AFTER `blending`');
CALL pms_add_col('intermediate_category_history', 'blending_names',  'VARCHAR(255) NULL AFTER `blending`');

-- 1.2) 08/12 - Định mức + lịch theo lần cân
CALL pms_add_col('quota',      'weigh_index', 'TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `stage_code`');
CALL pms_add_col('stage_plan', 'weigh_index', 'TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `stage_code`');
CALL pms_add_col('stage_plan', 'weigh_name',  'VARCHAR(100) NULL AFTER `weigh_index`');

-- Khóa duy nhất quota thêm weigh_index (chỉ đổi khi khóa chưa có weigh_index)
SET @has_wi = (SELECT COUNT(*) FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quota'
                 AND INDEX_NAME = 'uq_intermediate_finished_room_stage_code' AND COLUMN_NAME = 'weigh_index');
SET @has_idx = (SELECT COUNT(*) FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quota'
                  AND INDEX_NAME = 'uq_intermediate_finished_room_stage_code');
SET @sql = IF(@has_wi > 0,
    'SELECT ''quota: khóa duy nhất đã có weigh_index'' AS note',
    CONCAT('ALTER TABLE `quota` ',
           IF(@has_idx > 0, 'DROP INDEX `uq_intermediate_finished_room_stage_code`, ', ''),
           'ADD UNIQUE KEY `uq_intermediate_finished_room_stage_code` ',
           '(`intermediate_code`, `finished_product_code`, `room_id`, `stage_code`, `weigh_index`)'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 1.3) 10/12 - PC / THT tách 2 lần chạy song song (1, mặc định) hay nối tiếp (0)
CALL pms_add_col('intermediate_category',         'prepering_parallel', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepering_names`');
CALL pms_add_col('intermediate_category_history', 'prepering_parallel', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepering_names`');
CALL pms_add_col('intermediate_category',         'blending_parallel',  'TINYINT(1) NOT NULL DEFAULT 1 AFTER `blending_names`');
CALL pms_add_col('intermediate_category_history', 'blending_parallel',  'TINYINT(1) NOT NULL DEFAULT 1 AFTER `blending_names`');

-- 1.4) 10/12 - Chấp nhận danh mục BTP (danh mục đang có coi như đã chấp nhận: DEFAULT 1)
CALL pms_add_col('intermediate_category',         'prepared_by_id', 'BIGINT UNSIGNED NULL AFTER `prepared_by`');
CALL pms_add_col('intermediate_category_history', 'prepared_by_id', 'BIGINT UNSIGNED NULL AFTER `prepared_by`');
CALL pms_add_col('intermediate_category',         'approved',       'TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepared_by_id`');
CALL pms_add_col('intermediate_category_history', 'approved',       'TINYINT(1) NOT NULL DEFAULT 1 AFTER `prepared_by_id`');
CALL pms_add_col('intermediate_category',         'approved_by',    'VARCHAR(255) NULL AFTER `approved`');
CALL pms_add_col('intermediate_category_history', 'approved_by',    'VARCHAR(255) NULL AFTER `approved`');
CALL pms_add_col('intermediate_category',         'approved_at',    'TIMESTAMP NULL AFTER `approved_by`');
CALL pms_add_col('intermediate_category_history', 'approved_at',    'TIMESTAMP NULL AFTER `approved_by`');

-- 1.5) 10/12 - Phòng ĐGSC: chuyển sang ĐGTC Online (1, song song) / Offline (0, nối tiếp)
CALL pms_add_col('room', 'secondary_online', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `max_parallel`');

-- 1.6) Kiểm soát tồn BTP: ngày NL/BB không được vi phạm (JSON, null = tất cả)
CALL pms_add_col('wip_control_settings', 'date_rules',
    'VARCHAR(255) NULL COMMENT ''JSON các ngày NL/BB không được vi phạm, null = tất cả'' AFTER `bp_strategy`');

DROP PROCEDURE IF EXISTS pms_add_col;

-- =====================================================================================
-- PHẦN 2 - DỮ LIỆU ĐI KÈM
-- =====================================================================================

-- 2.1) 08/12 - Tách Đóng gói: ĐGSC = 7, ĐGTC = 10
--   Mã TP có ĐGSC mà thiếu ĐGTC (form Tạo mới cũ luôn ghi secondary_parkaging = 0) -> bật ĐGTC.
--   Mã nào chỉ làm ĐGTC: sau khi chạy, vào Danh mục Thành phẩm bỏ tick ĐGSC.
UPDATE finished_product_category
SET secondary_parkaging = 1
WHERE primary_parkaging = 1 AND secondary_parkaging = 0;

UPDATE stages SET name = 'ĐGSC', updated_at = NOW() WHERE code = 7;

INSERT INTO stages (code, name, create_by, created_at, updated_at)
SELECT 10, 'ĐGTC', 'System', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM stages WHERE code = 10);

-- 2.2) 09/12 - Khu ĐGTC (đang khai là phòng Bảo Trì) -> phòng sản xuất ĐGTC (stage_code 10)
--   Lịch Bảo Trì đang có trên các khu (stage_plan.stage_code = 8) giữ nguyên.
UPDATE room
SET stage_code = 10, stage = 'ĐGTC', only_maintenance = 0, updated_at = NOW()
WHERE stage_code IN (8, 10) AND (
       (deparment_code = 'PXV1' AND code LIKE 'SP1-KV%')
    OR (deparment_code = 'PXDN' AND code IN ('EP1 - KV1', 'EP1-KV2', 'EP1-KV3') AND production_group = 'ĐGSC-ĐGTC')
    OR (deparment_code = 'PXV2' AND code = 'SP1' AND production_group = 'ĐGSC-ĐGTC')
    OR (deparment_code = 'PXVH' AND code = 'HP1' AND production_group = 'ĐGSC-ĐGTC')
);

-- 2.3) 09/12 - Liên kết ĐGSC -> ĐGTC (PXDN, PXTN khai sau ở Dữ Liệu Gốc > Phòng Sản Xuất, nút 🔗)
INSERT INTO room_links (source_room_id, target_room_id, active, created_at, updated_at)
SELECT s.id, t.id, 1, NOW(), NOW()
FROM (
    SELECT 'PXV1' AS dep, 'S48A' AS src, 'SP1-KV1' AS dst UNION ALL
    SELECT 'PXV1', 'S48B', 'SP1-KV2'  UNION ALL
    SELECT 'PXV1', 'S48C', 'SP1-KV3'  UNION ALL
    SELECT 'PXV1', 'S49',  'SP1-KV4'  UNION ALL
    SELECT 'PXV1', 'S50',  'SP1-KV5'  UNION ALL
    SELECT 'PXV1', 'S51',  'SP1-KV6A' UNION ALL
    SELECT 'PXV1', 'S94',  'SP1-KV6B' UNION ALL
    SELECT 'PXV1', 'S52',  'SP1-KV7'  UNION ALL
    SELECT 'PXV1', 'S53A', 'SP1-KV8A' UNION ALL
    SELECT 'PXV1', 'S53B', 'SP1-KV8B' UNION ALL
    SELECT 'PXV1', 'S54',  'SP1-KV9'  UNION ALL
    SELECT 'PXV1', 'S55',  'SP1-KV10' UNION ALL
    SELECT 'PXV1', 'S80',  'SP1-KV11' UNION ALL
    SELECT 'PXV1', 'S81',  'SP1-KV12' UNION ALL
    SELECT 'PXV1', 'S82',  'SP1-KV13' UNION ALL
    SELECT 'PXV1', 'S83',  'SP1-KV14' UNION ALL
    SELECT 'PXV1', 'S84',  'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S85',  'SP1-KV16' UNION ALL
    SELECT 'PXV1', 'S64',  'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S64',  'SP1-KV16' UNION ALL
    SELECT 'PXV1', 'S63',  'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S63',  'SP1-KV16' UNION ALL
    SELECT 'PXV1', 'S65',  'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S65',  'SP1-KV16' UNION ALL
    SELECT 'PXV2', 'S13',  'SP1'      UNION ALL
    SELECT 'PXVH', 'H10',  'HP1'
) m
JOIN room s ON s.code = m.src AND s.deparment_code = m.dep AND s.stage_code = 7
JOIN room t ON t.code = m.dst AND t.deparment_code = m.dep AND t.stage_code = 10
WHERE NOT EXISTS (
    SELECT 1 FROM room_links l WHERE l.source_room_id = s.id AND l.target_room_id = t.id
);

-- 2.4) 09/12 - Gỡ quyền Kế Hoạch Năm Dự Kiến (giữ nguyên các bảng annual_plan_*)
DELETE FROM role_permission
 WHERE permission_id IN (SELECT id FROM (SELECT id FROM permissions WHERE name = 'layout_annual_plan') x);
DELETE FROM user_permission
 WHERE permission_id IN (SELECT id FROM (SELECT id FROM permissions WHERE name = 'layout_annual_plan') x);
DELETE FROM permissions WHERE name = 'layout_annual_plan';

-- 2.5) 10/12 - Quyền nút [Chấp nhận] danh mục BTP (nhóm 3 - Danh Mục), cấp cho nhóm quyền Schedualer
INSERT INTO permissions (permission_group, name, display_name, description, created_at, updated_at)
SELECT 3, 'category_intermediate_approve', 'Chấp nhận danh mục BTP',
       'Kiểm tra và Chấp nhận danh mục BTP mới tạo / vừa sửa của phân xưởng mình trước khi được sử dụng',
       NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'category_intermediate_approve');

INSERT INTO role_permission (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.name = 'category_intermediate_approve'
 WHERE r.name = 'Schedualer'
   AND NOT EXISTS (SELECT 1 FROM role_permission x WHERE x.role_id = r.id AND x.permission_id = p.id);

-- =====================================================================================
-- KIỂM TRA
-- =====================================================================================
SELECT code, name FROM stages WHERE code IN (7, 10);
SELECT deparment_code, COUNT(*) AS so_khu_dgtc FROM room WHERE stage_code = 10 GROUP BY deparment_code;
SELECT s.deparment_code, s.code AS dgsc, t.code AS dgtc
FROM room_links l JOIN room s ON s.id = l.source_room_id JOIN room t ON t.id = l.target_room_id
WHERE s.stage_code = 7 ORDER BY s.deparment_code, s.code;

-- Đọc information_schema phải BỌC trong bảng con "(...) AS k": câu SELECT ... FROM information_schema.xxx
-- đứng riêng làm phpMyAdmin đổi DB đang dùng sang information_schema (câu CUỐI file thì đổi cho CẢ FILE
-- khi file dưới 50 câu) -> #1044 Access denied / #1109 Unknown table.
SELECT `k`.* FROM (
    SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, COLUMN_DEFAULT, ORDINAL_POSITION
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'pms_IQOQPQ' AND (
           (TABLE_NAME IN ('intermediate_category', 'intermediate_category_history')
            AND COLUMN_NAME IN ('weight_1_names', 'prepering_names', 'prepering_parallel', 'blending_names',
                                'blending_parallel', 'prepared_by_id', 'approved', 'approved_by', 'approved_at'))
        OR (TABLE_NAME IN ('quota', 'stage_plan') AND COLUMN_NAME IN ('weigh_index', 'weigh_name'))
        OR (TABLE_NAME = 'room' AND COLUMN_NAME = 'secondary_online')
        OR (TABLE_NAME = 'wip_control_settings' AND COLUMN_NAME = 'date_rules'))
) AS `k`
ORDER BY `k`.`TABLE_NAME`, `k`.`ORDINAL_POSITION`;   -- mong đợi 24 dòng
