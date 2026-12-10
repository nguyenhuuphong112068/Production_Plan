-- =====================================================================
-- PMS Production Plan - Thay đổi CSDL ngày 09/12/2026
-- Bỏ chức năng Kế Hoạch Năm Dự Kiến: gỡ quyền layout_annual_plan
-- (nhóm quyền 14 "Kế Hoạch Năm" - quyền duy nhất của nhóm).
--
-- CÁCH IMPORT:
--   mysql -u <user> -p <database> < 2026_12_09_remove_annual_plan_permission.sql
--
-- LƯU Ý:
--   - Chạy lại nhiều lần vẫn an toàn: xoá theo tên quyền, không có thì bỏ qua.
--   - GIỮ NGUYÊN dữ liệu cũ: các bảng annual_plans, annual_plan_products,
--     annual_plan_monthly_data và tuỳ chọn bảng user_table_preferences
--     (annual_plan_tab1 / annual_plan_tab2) không bị xoá. Khi chắc chắn không
--     cần nữa có thể tự DROP 3 bảng annual_plan_* (theo thứ tự monthly_data ->
--     products -> plans vì có khoá ngoại).
--   - Cột plan_master.additional (đánh dấu lô Phát sinh) VẪN dùng ở Kế Hoạch
--     Sản Xuất và Theo Dõi Phát Hành, không liên quan tới file này.
-- =====================================================================

SET NAMES utf8mb4;

START TRANSACTION;

DELETE FROM `role_permission`
 WHERE `permission_id` IN (
        SELECT `id` FROM (
            SELECT `id` FROM `permissions` WHERE `name` = 'layout_annual_plan'
        ) AS `removed`
 );

DELETE FROM `user_permission`
 WHERE `permission_id` IN (
        SELECT `id` FROM (
            SELECT `id` FROM `permissions` WHERE `name` = 'layout_annual_plan'
        ) AS `removed`
 );

DELETE FROM `permissions` WHERE `name` = 'layout_annual_plan';

COMMIT;
