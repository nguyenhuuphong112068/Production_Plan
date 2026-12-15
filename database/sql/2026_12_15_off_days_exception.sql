-- =====================================================================================
-- 15/12/2026 - Ngày nghỉ công ty nhưng PHÂN XƯỞNG ĐI LÀM (bảng off_days_exception)
--
-- off_days = lịch nghỉ chung của công ty, đồng bộ tự động từ eO2 (lệnh offdays:sync), không nhập tay.
-- off_days_exception = các ngày trong off_days mà một phân xưởng cụ thể vẫn đi làm (làm bù, tăng ca...).
-- Với phân xưởng đó, ngày ngoại lệ được coi là ngày làm việc khi sắp lịch:
--   Lịch Sản Xuất Chart (nền ngày nghỉ, kéo thả), Sắp Lịch Tự Động (ô "Ngày không sắp lịch"),
--   tịnh tuyến, Gợi ý lịch cân, Gợi ý ĐGTC Offline.
-- Ngày nhận hàng kho, hồ sơ KCS, báo cáo vẫn theo lịch nghỉ công ty.
-- Nhập ở Dữ Liệu Gốc › Ngày Làm Việc Ngoại Lệ (quyền materData_offDaysException).
--
-- Chạy lại nhiều lần không sao. Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
-- =====================================================================================

-- 1. Bảng ngoại lệ
CREATE TABLE IF NOT EXISTS `off_days_exception` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `off_date` date NOT NULL COMMENT 'Ngày nghỉ công ty (off_days.off_date) mà phân xưởng vẫn đi làm',
  `deparment_code` varchar(20) NOT NULL COMMENT 'Mã phân xưởng: PXV1, PXV2, PXVH, PXTN, PXDN',
  `note` varchar(255) DEFAULT NULL COMMENT 'Lý do (làm bù, tăng ca...)',
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `off_days_exception_date_dep` (`off_date`, `deparment_code`),
  KEY `off_days_exception_dep` (`deparment_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Quyền chỉnh sửa (nhóm 2 - Dữ Liệu Gốc). Ai cũng xem được màn hình như các màn hình Dữ Liệu Gốc khác.
INSERT INTO `permissions` (`permission_group`, `name`, `display_name`, `description`, `created_at`, `updated_at`)
VALUES (
  2,
  'materData_offDaysException',
  'Ngày Làm Việc Ngoại Lệ - Cập nhật',
  'Đánh dấu ngày nghỉ công ty mà phân xưởng vẫn đi làm (sắp lịch của phân xưởng đó coi là ngày làm việc)',
  NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
  `permission_group` = VALUES(`permission_group`),
  `display_name`     = VALUES(`display_name`),
  `description`      = VALUES(`description`),
  `updated_at`       = NOW();

-- Cấp sẵn cho Admin và các nhóm quyền đang được sửa Phòng Sản Xuất (materData_room_update).
-- Thêm / bớt ở trang Phân Quyền (/User/role).
INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`)
SELECT DISTINCT `r`.`id`, `p`.`id`
  FROM `roles` `r`
  JOIN `permissions` `p` ON `p`.`name` = 'materData_offDaysException'
 WHERE `r`.`name` = 'Admin'
    OR `r`.`id` IN (SELECT `rp`.`role_id`
                      FROM `role_permission` `rp`
                      JOIN `permissions` `pr` ON `pr`.`id` = `rp`.`permission_id`
                     WHERE `pr`.`name` = 'materData_room_update');

-- KIỂM TRA: 1 dòng bảng + danh sách nhóm quyền được cấp
SHOW TABLES LIKE 'off_days_exception';
SELECT `r`.`id`, `r`.`name`, `p`.`name` AS `quyen`
  FROM `role_permission` `rp`
  JOIN `roles` `r` ON `r`.`id` = `rp`.`role_id`
  JOIN `permissions` `p` ON `p`.`id` = `rp`.`permission_id`
 WHERE `p`.`name` = 'materData_offDaysException';
