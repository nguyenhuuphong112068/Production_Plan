-- =====================================================================================
-- 17/12/2026 - Danh Mục › API (hoạt chất) và Phân loại sản phẩm BTP / TP theo API
--
-- api_material      = mỗi dòng 1 mã RA của MMS (mstmaterial.MatTY1 = 'RA' - Raw Active), đồng bộ tự động
--                     mỗi giờ (lệnh api:sync-mms) hoặc nút "Đồng bộ MMS". Người dùng khai báo nhóm cho từng mã
--                     (1 hoặc nhiều nhóm, cùng danh sách 5 nhóm cũ của Danh mục BTP - App\Support\ProductGroup).
-- api_bom / api_bom_item = công thức NL hiện hành của từng mã BTP trên MMS (MstBOM + MstBOMItem):
--                     bản đã duyệt (BOMAp = 1) có RevNo lớn nhất; chưa có bản duyệt thì bản mới nhất.
--                     api_bom_item chỉ giữ các dòng API (mã RA).
-- Phân loại sản phẩm của BTP = hợp các nhóm của mọi API trong công thức, bỏ "Normal" khi đã có nhóm khác;
-- TP lấy theo BTP. Ô "Phân loại sản phẩm" trên form Danh mục BTP đã bỏ (cột intermediate_category.product_group
-- giữ lại nhưng không đọc / ghi nữa).
--
-- Chạy lại nhiều lần không sao. Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
-- Sau khi chạy: vào Danh Mục › API bấm "Đồng bộ MMS" (hoặc chờ lượt tự động đầu giờ).
-- =====================================================================================

CREATE TABLE IF NOT EXISTS `api_material` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mat_id` varchar(40) NOT NULL COMMENT 'MMS mstmaterial.MatID (MatTY1 = RA)',
  `mat_name` varchar(255) DEFAULT NULL COMMENT 'MMS MatNM',
  `api_name` varchar(255) DEFAULT NULL COMMENT 'Tên hoạt chất = phần MatNM trước dấu ( - để gợi ý các mã cùng hoạt chất',
  `api_label` varchar(255) DEFAULT NULL COMMENT 'Tên API hiển thị = MatNM bỏ phần nhà sản xuất',
  `mfg_name` varchar(500) DEFAULT NULL COMMENT 'Nhà sản xuất: MMS MSTSUPMAT.mfgid -> MSTSUP.SupNM',
  `mat_uom` varchar(20) DEFAULT NULL,
  `mms_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'MMS MatSTS = 0',
  `mms_approved` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'MMS MatAP = 1',
  `mms_missing` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = không còn là mã RA trên MMS',
  `product_group` varchar(20) DEFAULT NULL COMMENT 'Mã nhóm tăng dần, ngăn bởi dấu phẩy (vd 2,5); NULL = chưa phân loại',
  `note` varchar(500) DEFAULT NULL,
  `classified_by` varchar(255) DEFAULT NULL,
  `classified_at` timestamp NULL DEFAULT NULL,
  `synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_material_mat_id` (`mat_id`),
  KEY `api_material_api_name` (`api_name`(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17/12/2026: cột Tên API + NSX (CSDL đã chạy bản đầu của file này thì thêm cột ở đây)
DROP PROCEDURE IF EXISTS pms_api_material_add_mfg;
DELIMITER $$
CREATE PROCEDURE pms_api_material_add_mfg()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'api_material' AND COLUMN_NAME = 'api_label') THEN
        ALTER TABLE `api_material` ADD COLUMN `api_label` varchar(255) DEFAULT NULL
            COMMENT 'Tên API hiển thị = MatNM bỏ phần nhà sản xuất' AFTER `api_name`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'api_material' AND COLUMN_NAME = 'mfg_name') THEN
        ALTER TABLE `api_material` ADD COLUMN `mfg_name` varchar(500) DEFAULT NULL
            COMMENT 'Nhà sản xuất: MMS MSTSUPMAT.mfgid -> MSTSUP.SupNM' AFTER `api_label`;
    END IF;
END$$
DELIMITER ;
CALL pms_api_material_add_mfg();
DROP PROCEDURE IF EXISTS pms_api_material_add_mfg;

CREATE TABLE IF NOT EXISTS `api_material_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `api_material_id` int(11) NOT NULL,
  `mat_id` varchar(40) NOT NULL,
  `action` varchar(20) NOT NULL COMMENT 'classify | mms_new | mms_change | mms_missing',
  `product_group_old` varchar(20) DEFAULT NULL,
  `product_group_new` varchar(20) DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `change_reason` varchar(500) DEFAULT NULL,
  `detail` varchar(1000) DEFAULT NULL COMMENT 'Thay đổi từ MMS: tên / trạng thái cũ -> mới',
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `api_material_history_material` (`api_material_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_bom` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prd_id` varchar(40) NOT NULL COMMENT 'MMS MstBOM.PrdID (mã BTP)',
  `rev_no` double NOT NULL COMMENT 'MstBOM.RevNo - số nội bộ, luôn tăng',
  `revision` varchar(20) DEFAULT NULL COMMENT 'MstBOM.Revno1 - Version người dùng thấy',
  `bom_approved` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0 = MMS chưa có bản duyệt, đang dùng bản mới nhất',
  `approved_at` datetime DEFAULT NULL COMMENT 'MstBOM.bomApon',
  `api_count` smallint(6) NOT NULL DEFAULT 0,
  `synced_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_bom_prd_id` (`prd_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_bom_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prd_id` varchar(40) NOT NULL,
  `mat_id` varchar(40) NOT NULL COMMENT 'Mã RA',
  `prd_stage` varchar(255) DEFAULT NULL COMMENT 'MstBOMItem.PrdStage (nhiều công đoạn ngăn bởi dấu phẩy)',
  `mat_qty` double DEFAULT NULL,
  `uom` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_bom_item_prd_mat` (`prd_id`, `mat_id`),
  KEY `api_bom_item_mat_id` (`mat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_sync_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `triggered_by` varchar(255) DEFAULT NULL COMMENT 'Người bấm Đồng bộ MMS, hoặc "Tự động"',
  `summary` text DEFAULT NULL COMMENT 'JSON tóm tắt thay đổi',
  `error` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quyền khai báo nhóm API + bấm Đồng bộ MMS (nhóm 3 - Danh Mục). Ai đăng nhập cũng xem được màn hình.
INSERT INTO `permissions` (`permission_group`, `name`, `display_name`, `description`, `created_at`, `updated_at`)
VALUES (
  3,
  'category_api_update',
  'Danh mục API - Khai báo nhóm',
  'Khai báo nhóm (PDE / Kháng sinh / Normal / Oncology + Hormone) cho mã API (RA) của MMS; phân loại sản phẩm BTP / TP tính theo API',
  NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  `permission_group` = VALUES(`permission_group`),
  `display_name`     = VALUES(`display_name`),
  `description`      = VALUES(`description`),
  `updated_at`       = NOW();

-- Cấp sẵn cho Admin và các nhóm quyền đang sửa được Danh mục BTP (trước đây khai báo phân loại sản phẩm ở đó).
-- Thêm / bớt ở trang Phân Quyền (/User/role).
INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`)
SELECT DISTINCT `r`.`id`, `p`.`id`
  FROM `roles` `r`
  JOIN `permissions` `p` ON `p`.`name` = 'category_api_update'
 WHERE `r`.`name` = 'Admin'
    OR `r`.`id` IN (SELECT `rp`.`role_id`
                      FROM `role_permission` `rp`
                      JOIN `permissions` `pr` ON `pr`.`id` = `rp`.`permission_id`
                     WHERE `pr`.`name` = 'category_intermediate_update');

-- KIỂM TRA: 5 bảng + danh sách nhóm quyền được cấp
SHOW TABLES LIKE 'api\_%';
SELECT `r`.`id`, `r`.`name`, `p`.`name` AS `quyen`
  FROM `role_permission` `rp`
  JOIN `roles` `r` ON `r`.`id` = `rp`.`role_id`
  JOIN `permissions` `p` ON `p`.`id` = `rp`.`permission_id`
 WHERE `p`.`name` = 'category_api_update';
