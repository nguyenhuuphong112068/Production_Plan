-- =====================================================================================
-- 14/12/2026 - Nhóm quyền "Offline SP Scheduler" (Người Lập Lịch ĐGTC Offline)
--
-- Nhóm quyền CHÍNH (user_management.userGroup) là Offline SP Scheduler thì trên Lịch Sản Xuất Chart:
--   - chỉ sắp / kéo thả / xoá / Submit lịch ĐGTC (stage_code 10) có ĐGSC (7) liền trước ở phòng OFFLINE
--     (room.secondary_online = 0), chỉ vào khu ĐGTC liên kết với phòng ĐGSC, không bắt đầu trước khi ĐGSC xong;
--   - tạo / sắp / Submit "9. Sự Kiện Khác" ở khu ĐGTC;
--   - Khóa TTSX chỉ khóa các khu ĐGTC (scheduling_locks dòng "<PX>:SP");
--   - không dùng được sắp lịch tự động, xoá hàng loạt, tịnh tiến, chiến dịch...
-- Code: App\Support\OfflineSpScheduler, ScopedScheduler, App\Services\OfflineSecondaryService, FullCalender.jsx,
--       resources/js/Plugins/OfflineSp.
-- Tên role so sánh cứng trong code: KHÔNG đổi tên ở /User/role.
--
-- Cột stage_plan.secondary_pushed_at: ĐGTC Offline bị TỰ ĐẨY LÙI vì ĐGSC dời trễ (Gantt hiện ⚠, người sắp lịch xem lại;
-- tự xoá khi người dùng dời / gợi ý lại ĐGTC đó).
--
-- Chạy lại nhiều lần không sao. Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
--
-- LƯU Ý phpMyAdmin: KHÔNG thêm câu "SELECT ... FROM information_schema.xxx" đứng riêng (nhất là câu cuối file).
-- phpMyAdmin đọc câu CUỐI trước khi chạy; nếu câu đó SELECT từ information_schema thì nó chạy CẢ FILE
-- trong CSDL information_schema -> #1044 Access denied / #1109 Unknown table. Đọc information_schema
-- trong "SET @x = (SELECT ...)" thì không sao; kiểm tra cột dùng SHOW COLUMNS.
-- =====================================================================================

-- 1. Cột đánh dấu ĐGTC Offline bị tự đẩy lùi
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stage_plan' AND COLUMN_NAME = 'secondary_pushed_at');
SET @sql = IF(@has_col = 0,
    'ALTER TABLE `stage_plan` ADD COLUMN `secondary_pushed_at` DATETIME NULL DEFAULT NULL COMMENT ''ĐGTC Offline bị tự đẩy lùi theo ĐGSC (chờ xem lại)''',
    'SELECT ''secondary_pushed_at đã có''');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- 2. Nhóm quyền
INSERT INTO `roles` (`name`, `display_name`, `description`, `active`, `created_at`, `updated_at`)
SELECT 'Offline SP Scheduler', 'Người Lập Lịch ĐGTC Offline',
       'Sắp lịch Đóng Gói Thứ Cấp Offline: trên Lịch Sản Xuất Chart chỉ sắp lịch và Submit ĐGTC sau phòng ĐGSC Offline và Sự Kiện Khác ở khu ĐGTC',
       1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `name` = 'Offline SP Scheduler');

-- Quyền cấp sẵn (như Weighing Scheduler): tải lô chờ sắp lịch + các màn hình xem. Thêm / bớt ở trang Phân Quyền (/User/role).
INSERT INTO `role_permission` (`role_id`, `permission_id`)
SELECT `r`.`id`, `p`.`id`
  FROM `roles` `r`
  JOIN `permissions` `p` ON `p`.`name` IN (
        'loading_plan_waiting', 'layout_history', 'layout_quarantine', 'layout_warning',
        'layout_wip_coverage', 'layout_daily_report', 'layout_weekly_report',
        'schedual_wip_rows', 'user_guide_view')
 WHERE `r`.`name` = 'Offline SP Scheduler'
   AND NOT EXISTS (SELECT 1 FROM `role_permission` `x` WHERE `x`.`role_id` = `r`.`id` AND `x`.`permission_id` = `p`.`id`);

-- KIỂM TRA: 1 dòng cột secondary_pushed_at + 1 dòng nhóm quyền (so_quyen = 9)
SHOW COLUMNS FROM `stage_plan` LIKE 'secondary_pushed_at';
SELECT `r`.`id`, `r`.`name`, COUNT(`rp`.`permission_id`) AS `so_quyen`
  FROM `roles` `r` LEFT JOIN `role_permission` `rp` ON `rp`.`role_id` = `r`.`id`
 WHERE `r`.`name` = 'Offline SP Scheduler'
 GROUP BY `r`.`id`, `r`.`name`;
