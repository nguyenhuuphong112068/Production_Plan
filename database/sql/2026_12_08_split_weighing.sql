-- =====================================================================================
-- 08/12/2026 - Tách Cân NL thành nhiều lần cân, mỗi lần có định mức riêng
--
-- - intermediate_category(_history).weight_1_names: tên từng lần cân, cách nhau bởi "|"
--   (vd "Cân NL PC1|Cân NL PC2"). Số lần cân vẫn khai ở ô Cân Nguyên Liệu (2 hoặc tỷ lệ 1:1).
-- - quota.weigh_index: định mức của lần cân thứ mấy (mặc định 1), đưa vào khóa duy nhất.
-- - stage_plan.weigh_index / weigh_name: lần cân + tên, ghi lúc Gửi kế hoạch.
--
-- Giống migration 2026_12_08_100000_add_weigh_index_for_split_weighing.php.
-- Chạy MỘT lần (ADD COLUMN chạy lại sẽ báo cột đã có - bỏ qua được).
-- =====================================================================================

ALTER TABLE `intermediate_category`
    ADD COLUMN `weight_1_names` VARCHAR(255) NULL AFTER `weight_1`;

ALTER TABLE `intermediate_category_history`
    ADD COLUMN `weight_1_names` VARCHAR(255) NULL AFTER `weight_1`;

ALTER TABLE `quota`
    ADD COLUMN `weigh_index` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `stage_code`;

ALTER TABLE `quota`
    DROP INDEX `uq_intermediate_finished_room_stage_code`,
    ADD UNIQUE KEY `uq_intermediate_finished_room_stage_code`
        (`intermediate_code`, `finished_product_code`, `room_id`, `stage_code`, `weigh_index`);

ALTER TABLE `stage_plan`
    ADD COLUMN `weigh_index` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `stage_code`,
    ADD COLUMN `weigh_name` VARCHAR(100) NULL AFTER `weigh_index`;

-- -------------------------------------------------------------------------------------
-- 08/12/2026 (bổ sung) - Tách Pha Chế (PC1, PC2) và Trộn Hoàn Tất (THT1, THT2)
-- Tên từng phần, cách nhau "|". Số phần + tỷ lệ ở ô prepering / blending (1:1, 3:1...).
-- Giống migration 2026_12_08_110000_add_split_names_for_pc_tht.php.
-- -------------------------------------------------------------------------------------

ALTER TABLE `intermediate_category`
    ADD COLUMN `prepering_names` VARCHAR(255) NULL AFTER `prepering`,
    ADD COLUMN `blending_names` VARCHAR(255) NULL AFTER `blending`;

ALTER TABLE `intermediate_category_history`
    ADD COLUMN `prepering_names` VARCHAR(255) NULL AFTER `prepering`,
    ADD COLUMN `blending_names` VARCHAR(255) NULL AFTER `blending`;
