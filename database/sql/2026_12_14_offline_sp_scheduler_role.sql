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
-- =====================================================================================

-- 1. Cột đánh dấu ĐGTC Offline bị tự đẩy lùi
SET @pms_db = DATABASE();
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = @pms_db AND TABLE_NAME = 'stage_plan' AND COLUMN_NAME = 'secondary_pushed_at');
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

-- KIỂM TRA
SELECT `r`.`id`, `r`.`name`, COUNT(`rp`.`permission_id`) AS `so_quyen`
  FROM `roles` `r` LEFT JOIN `role_permission` `rp` ON `rp`.`role_id` = `r`.`id`
 WHERE `r`.`name` = 'Offline SP Scheduler'
 GROUP BY `r`.`id`, `r`.`name`;
SELECT COUNT(*) AS `co_cot_secondary_pushed_at` FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = @pms_db AND TABLE_NAME = 'stage_plan' AND COLUMN_NAME = 'secondary_pushed_at';
