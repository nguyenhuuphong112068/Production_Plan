-- =====================================================================================
-- 09/12/2026 - Gộp toàn bộ 213 migration của database/migrations (tới 2026_12_08_110000)
-- thành file này: php artisan schema:dump từ DB local, sau đó bỏ:
--   * bảng sao lưu bk_20261106_* (không dùng);
--   * bảng wip_control_* và dòng migrations của plugin RoomWip: plugin tự tạo qua
--     app/Plugins/*/database/migrations (gỡ plugin thì gỡ luôn phần của nó).
--
-- Laravel CHỈ nạp file này khi bảng migrations đang trống (DB mới hoàn toàn).
-- DB đã có (local, server) không bị ảnh hưởng. File chỉ có cấu trúc + bảng migrations:
-- quyền/role/dữ liệu gốc mà migration cũ từng chèn KHÔNG có ở đây.
-- Migration mới: tạo file trong database/migrations như bình thường.
-- =====================================================================================
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `ai_metadata`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_metadata` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_name` varchar(255) NOT NULL COMMENT 'Tên bảng trong DB',
  `description` text NOT NULL COMMENT 'Mô tả chức năng của bảng',
  `keywords` text DEFAULT NULL COMMENT 'Các từ khóa gợi nhớ (cách người dùng hay hỏi)',
  `key_columns` text DEFAULT NULL COMMENT 'Các cột quan trọng cần lưu ý (dạng JSON hoặc text)',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `annual_plan_monthly_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `annual_plan_monthly_data` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `annual_plan_product_id` bigint(20) unsigned NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `planned_batches` int(11) DEFAULT NULL,
  `planned_quantity` int(11) DEFAULT NULL,
  `actual_issue` int(11) DEFAULT NULL,
  `inventory_wip` int(11) DEFAULT NULL,
  `inventory_fg` int(11) DEFAULT NULL,
  `safety_stock` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `annual_plan_monthly_data_annual_plan_product_id_foreign` (`annual_plan_product_id`),
  CONSTRAINT `annual_plan_monthly_data_annual_plan_product_id_foreign` FOREIGN KEY (`annual_plan_product_id`) REFERENCES `annual_plan_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `annual_plan_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `annual_plan_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `annual_plan_id` bigint(20) unsigned NOT NULL,
  `finished_product_category_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `annual_plan_products_annual_plan_id_foreign` (`annual_plan_id`),
  CONSTRAINT `annual_plan_products_annual_plan_id_foreign` FOREIGN KEY (`annual_plan_id`) REFERENCES `annual_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `annual_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `annual_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `year` int(11) NOT NULL,
  `deparment_code` varchar(10) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` bigint(20) unsigned NOT NULL,
  `stage_plan_id` bigint(20) unsigned NOT NULL,
  `activity_type` varchar(2) NOT NULL DEFAULT 'SX',
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_activities_unique` (`assignment_id`,`stage_plan_id`,`activity_type`),
  KEY `assignment_activities_stage_plan_id_index` (`stage_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_cancellations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_cancellations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_plan_id` varchar(255) NOT NULL,
  `deparment_code` varchar(10) NOT NULL,
  `stage_groups_code` varchar(20) NOT NULL,
  `reported_date` date DEFAULT NULL,
  `cancelled_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_cancellations_unique` (`stage_plan_id`,`deparment_code`,`stage_groups_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_personnel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_personnel` (
  `assignment_id` bigint(20) unsigned NOT NULL,
  `personnel_id` bigint(20) unsigned NOT NULL,
  `notification` text DEFAULT NULL,
  `operation_type` varchar(50) DEFAULT NULL,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`assignment_id`,`personnel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_personnel_time_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_personnel_time_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` bigint(20) unsigned NOT NULL,
  `personnel_id` bigint(20) unsigned NOT NULL,
  `personnel_name` varchar(255) DEFAULT NULL,
  `reported_date` date DEFAULT NULL,
  `production_code` varchar(50) DEFAULT NULL,
  `group_code` varchar(50) DEFAULT NULL,
  `room_name` varchar(255) DEFAULT NULL,
  `old_start` datetime DEFAULT NULL,
  `old_end` datetime DEFAULT NULL,
  `new_start` datetime DEFAULT NULL,
  `new_end` datetime DEFAULT NULL,
  `old_hours` decimal(6,2) DEFAULT NULL,
  `new_hours` decimal(6,2) DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `changed_by_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `apt_logs_assignment_personnel` (`assignment_id`,`personnel_id`),
  KEY `apt_logs_lookup` (`reported_date`,`production_code`,`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_suggestions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_suggestions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `target_date` date NOT NULL,
  `room_id` varchar(255) DEFAULT NULL,
  `work_location` varchar(255) DEFAULT NULL,
  `deparment_code` varchar(255) DEFAULT NULL,
  `stage_groups_code` varchar(255) DEFAULT NULL,
  `shift` varchar(255) DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `personnel_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_plan_id` varchar(1000) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `work_location` varchar(100) DEFAULT NULL,
  `stage_groups_code` tinyint(4) NOT NULL,
  `deparment_code` varchar(50) DEFAULT NULL,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `Sheet` tinyint(4) DEFAULT NULL,
  `Job_description` text DEFAULT NULL,
  `number_of_employes` tinyint(4) DEFAULT 0,
  `Num_of_per_Level_3` tinyint(4) NOT NULL,
  `assigned_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `off_stream` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_dept_start` (`deparment_code`,`start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audittriallog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audittriallog` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `userName` varchar(10) NOT NULL,
  `action` varchar(255) NOT NULL,
  `table_Audit` varchar(255) NOT NULL,
  `record_Id_AuditTrial` bigint(20) unsigned NOT NULL,
  `old_values` text DEFAULT NULL,
  `new_values` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `blister_mold`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blister_mold` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `deparment_code` varchar(5) DEFAULT NULL,
  `stage_code` tinyint(4) NOT NULL DEFAULT 7,
  `amount` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `blister_type_code` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blister_mold_dept_code_unique` (`deparment_code`,`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `blister_mold_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blister_mold_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `blister_mold_id` bigint(20) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `deparment_code` varchar(5) DEFAULT NULL,
  `stage_code` tinyint(4) NOT NULL DEFAULT 7,
  `amount` tinyint(4) DEFAULT NULL,
  `blister_type_code` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `blister_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blister_type` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` int(11) DEFAULT NULL,
  `stage_code` tinyint(4) NOT NULL DEFAULT 7,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blister_type_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `blister_type_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blister_type_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `blister_type_id` bigint(20) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `code` int(11) DEFAULT NULL,
  `stage_code` tinyint(4) NOT NULL DEFAULT 7,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bom_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bom_item` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_caterogy_id` varchar(20) DEFAULT NULL,
  `code` varchar(20) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `qty` decimal(18,6) DEFAULT NULL,
  `uom` varchar(50) DEFAULT NULL,
  `Revno` int(11) DEFAULT NULL,
  `mat_par_type` int(11) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `calibration_maintenance_assessment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calibration_maintenance_assessment` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_plan_id` bigint(20) unsigned DEFAULT NULL,
  `plan_master_id` bigint(20) unsigned DEFAULT NULL,
  `assessment_date` datetime DEFAULT NULL,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `room_name` varchar(255) DEFAULT NULL COMMENT 'Khu vực tự nhập khi công việc ngoài kế hoạch không thuộc phòng nào trong danh mục',
  `equipment_name` varchar(255) DEFAULT NULL,
  `type_name` varchar(50) DEFAULT NULL,
  `deparment_code` varchar(50) DEFAULT NULL,
  `star_rating` tinyint(3) unsigned NOT NULL,
  `comment` text DEFAULT NULL,
  `employees_code` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`employees_code`)),
  `created_by` varchar(255) DEFAULT NULL,
  `updated_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `calibration_maintenance_assessment_stage_plan_id_unique` (`stage_plan_id`),
  KEY `calibration_maintenance_assessment_plan_master_id_index` (`plan_master_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_group_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_group_members` (
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NULL DEFAULT current_timestamp(),
  `last_read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`group_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `type` tinyint(4) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_message_reactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_message_reactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) NOT NULL,
  `reaction` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_message_reaction` (`message_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) DEFAULT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `is_recalled` tinyint(1) DEFAULT 0,
  `reply_to_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `deparments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deparments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `shortName` varchar(100) NOT NULL,
  `active` tinyint(1) NOT NULL,
  `prepareBy` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deparments_name_unique` (`name`),
  UNIQUE KEY `deparments_shortname_unique` (`shortName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `deparments_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deparments_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deparment_id` bigint(20) NOT NULL,
  `shortName` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `prepareBy` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dosage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dosage` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `active` tinyint(1) NOT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dosage_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dosage_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dosage_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `dosage_id` bigint(20) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employees_id` bigint(20) unsigned NOT NULL,
  `production_code` varchar(50) NOT NULL DEFAULT '',
  `is_main` tinyint(1) NOT NULL DEFAULT 0,
  `group_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `room_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `priority_level` tinyint(4) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ea_unique_assignment` (`employees_id`,`production_code`,`group_id`,`room_id`),
  KEY `employee_assignments_employees_id_index` (`employees_id`),
  KEY `employee_assignments_production_code_index` (`production_code`),
  KEY `employee_assignments_group_id_index` (`group_id`),
  KEY `employee_assignments_room_id_index` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employees_id` bigint(20) unsigned NOT NULL,
  `product_type` varchar(3) NOT NULL,
  `product_code` varchar(20) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `updated_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_products_unique` (`employees_id`,`product_type`,`product_code`),
  KEY `employee_products_product_index` (`product_type`,`product_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `hasAssignment` tinyint(1) NOT NULL DEFAULT 1,
  `active` tinyint(1) DEFAULT 1,
  `on_maternity_leave` tinyint(1) NOT NULL DEFAULT 0,
  `on_long_leave` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Tình trạng nghỉ phép dài hạn',
  `resign` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `maternity_leave_updated_by` varchar(100) DEFAULT NULL,
  `maternity_leave_updated_at` timestamp NULL DEFAULT NULL,
  `long_leave_updated_by` varchar(255) DEFAULT NULL,
  `long_leave_updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `explanation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `explanation` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reported_date` date NOT NULL,
  `stage_code` tinyint(3) unsigned NOT NULL,
  `content` text NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_report_stage` (`reported_date`,`stage_code`,`deparment_code`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `finished_product_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `finished_product_category` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `process_code` varchar(40) NOT NULL,
  `finished_product_code` varchar(20) NOT NULL,
  `intermediate_code` varchar(20) NOT NULL,
  `product_name_id` mediumint(8) unsigned NOT NULL,
  `market_id` mediumint(8) unsigned NOT NULL,
  `general_market` varchar(20) DEFAULT NULL,
  `specification_id` mediumint(8) unsigned NOT NULL,
  `batch_qty` double NOT NULL,
  `unit_batch_qty` varchar(10) NOT NULL,
  `primary_parkaging` tinyint(1) NOT NULL,
  `secondary_parkaging` tinyint(1) NOT NULL,
  `print_packaging` tinyint(1) NOT NULL DEFAULT 0,
  `deparment_code` varchar(5) NOT NULL,
  `pharmacist_id` bigint(20) unsigned DEFAULT NULL,
  `cancel` tinyint(1) NOT NULL DEFAULT 0,
  `IsHypothesis` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `registration_expiry` date DEFAULT NULL,
  `classification` varchar(255) DEFAULT NULL,
  `customer_type` varchar(255) DEFAULT NULL,
  `shelf_life` int(10) unsigned DEFAULT NULL,
  `packaging_spec` int(10) unsigned DEFAULT NULL,
  `avg_sales_box` int(10) unsigned DEFAULT NULL,
  `avg_sales_pill` int(10) unsigned DEFAULT NULL,
  `average_astimated_box` int(10) unsigned DEFAULT NULL,
  `change_reason` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finished_product_category_process_code_unique` (`process_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `finished_product_category_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `finished_product_category_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `process_code` varchar(100) DEFAULT NULL,
  `finished_product_code` varchar(50) DEFAULT NULL,
  `intermediate_code` varchar(50) DEFAULT NULL,
  `product_name_id` bigint(20) unsigned DEFAULT NULL,
  `market_id` bigint(20) unsigned DEFAULT NULL,
  `general_market` varchar(20) DEFAULT NULL,
  `specification_id` bigint(20) unsigned DEFAULT NULL,
  `batch_qty` decimal(15,2) DEFAULT NULL,
  `unit_batch_qty` varchar(50) DEFAULT NULL,
  `primary_parkaging` varchar(255) DEFAULT NULL,
  `secondary_parkaging` varchar(255) DEFAULT NULL,
  `print_packaging` tinyint(1) DEFAULT NULL,
  `deparment_code` varchar(50) DEFAULT NULL,
  `cancel` tinyint(1) NOT NULL DEFAULT 0,
  `IsHypothesis` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `registration_expiry` date DEFAULT NULL,
  `classification` varchar(100) DEFAULT NULL,
  `customer_type` varchar(100) DEFAULT NULL,
  `shelf_life` int(11) DEFAULT NULL,
  `packaging_spec` int(11) DEFAULT NULL,
  `avg_sales_box` int(11) DEFAULT NULL,
  `avg_sales_pill` int(11) DEFAULT NULL,
  `average_astimated_box` int(11) DEFAULT NULL,
  `pharmacist_id` bigint(20) unsigned DEFAULT NULL,
  `change_reason` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `finished_product_mold`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `finished_product_mold` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `finished_product_category_id` bigint(20) unsigned NOT NULL,
  `blister_mold_id` bigint(20) unsigned NOT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `finished_product_mold_finished_product_category_id_foreign` (`finished_product_category_id`),
  KEY `finished_product_mold_blister_mold_id_foreign` (`blister_mold_id`),
  CONSTRAINT `finished_product_mold_blister_mold_id_foreign` FOREIGN KEY (`blister_mold_id`) REFERENCES `blister_mold` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finished_product_mold_finished_product_category_id_foreign` FOREIGN KEY (`finished_product_category_id`) REFERENCES `finished_product_category` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `shortName` varchar(255) DEFAULT NULL,
  `prepareBy` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `groups_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `schedual_id` bigint(20) unsigned NOT NULL,
  `ins_id` bigint(20) unsigned NOT NULL,
  `startDate` datetime NOT NULL,
  `endDate` datetime NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `analyst` varchar(100) NOT NULL,
  `result` varchar(20) NOT NULL,
  `relativeReport` varchar(255) DEFAULT NULL,
  `prepareBy` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hplc_instrument`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hplc_instrument` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(30) NOT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hplc_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hplc_status` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ins_id` tinyint(3) unsigned DEFAULT NULL,
  `column` varchar(20) DEFAULT NULL,
  `analyst` varchar(100) DEFAULT NULL,
  `sample_name` varchar(255) DEFAULT NULL,
  `batch_no` varchar(100) DEFAULT NULL,
  `stage` varchar(100) DEFAULT NULL,
  `test` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intermediate_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intermediate_category` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `intermediate_code` varchar(20) NOT NULL,
  `product_name_id` mediumint(8) unsigned NOT NULL,
  `batch_size` double NOT NULL,
  `unit_batch_size` varchar(10) NOT NULL,
  `batch_qty` double NOT NULL,
  `unit_batch_qty` varchar(10) NOT NULL,
  `dosage_id` smallint(5) unsigned NOT NULL,
  `weight_1` varchar(10) NOT NULL,
  `weight_1_names` varchar(255) DEFAULT NULL,
  `weight_2` varchar(10) NOT NULL,
  `prepering` varchar(10) NOT NULL,
  `prepering_names` varchar(255) DEFAULT NULL,
  `prepering_parallel` tinyint(1) NOT NULL DEFAULT 1,
  `blending` varchar(10) NOT NULL,
  `blending_names` varchar(255) DEFAULT NULL,
  `blending_parallel` tinyint(1) NOT NULL DEFAULT 1,
  `forming` varchar(10) NOT NULL,
  `coating` varchar(10) NOT NULL,
  `quarantine_total` double DEFAULT NULL,
  `quarantine_weight` double DEFAULT NULL,
  `quarantine_preparing` double DEFAULT NULL,
  `quarantine_dry_granule` double DEFAULT NULL,
  `quarantine_blending` double DEFAULT NULL,
  `quarantine_forming` double DEFAULT NULL,
  `quarantine_coating` double DEFAULT NULL,
  `quarantine_time_unit` tinyint(1) NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `pharmacist_id` bigint(20) unsigned DEFAULT NULL,
  `product_group` varchar(20) DEFAULT NULL,
  `cancel` tinyint(1) NOT NULL DEFAULT 0,
  `IsHypothesis` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) NOT NULL,
  `prepared_by_id` bigint(20) unsigned DEFAULT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` varchar(255) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `change_reason` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `intermediate_category_intermediate_code_unique` (`intermediate_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intermediate_category_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intermediate_category_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `intermediate_code` varchar(50) DEFAULT NULL,
  `product_name_id` bigint(20) unsigned DEFAULT NULL,
  `batch_size` int(11) DEFAULT NULL,
  `unit_batch_size` varchar(50) DEFAULT NULL,
  `batch_qty` decimal(15,2) DEFAULT NULL,
  `unit_batch_qty` varchar(50) DEFAULT NULL,
  `dosage_id` bigint(20) unsigned DEFAULT NULL,
  `weight_1` varchar(10) NOT NULL DEFAULT '0',
  `weight_1_names` varchar(255) DEFAULT NULL,
  `weight_2` varchar(10) NOT NULL DEFAULT '0',
  `prepering` varchar(10) NOT NULL DEFAULT '0',
  `prepering_names` varchar(255) DEFAULT NULL,
  `prepering_parallel` tinyint(1) NOT NULL DEFAULT 1,
  `blending` varchar(10) NOT NULL DEFAULT '0',
  `blending_names` varchar(255) DEFAULT NULL,
  `blending_parallel` tinyint(1) NOT NULL DEFAULT 1,
  `forming` varchar(10) NOT NULL DEFAULT '0',
  `coating` varchar(10) NOT NULL DEFAULT '0',
  `quarantine_total` varchar(50) DEFAULT NULL,
  `quarantine_weight` varchar(50) DEFAULT NULL,
  `quarantine_preparing` varchar(50) DEFAULT NULL,
  `quarantine_dry_granule` double DEFAULT NULL,
  `quarantine_blending` varchar(50) DEFAULT NULL,
  `quarantine_forming` varchar(50) DEFAULT NULL,
  `quarantine_coating` varchar(50) DEFAULT NULL,
  `quarantine_time_unit` varchar(50) DEFAULT NULL,
  `deparment_code` varchar(50) DEFAULT NULL,
  `cancel` tinyint(1) NOT NULL DEFAULT 0,
  `IsHypothesis` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) DEFAULT NULL,
  `prepared_by_id` bigint(20) unsigned DEFAULT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` varchar(255) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pharmacist_id` bigint(20) unsigned DEFAULT NULL,
  `product_group` varchar(20) DEFAULT NULL,
  `change_reason` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intermediate_mold`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intermediate_mold` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `intermediate_code` varchar(50) NOT NULL,
  `blister_mold_id` bigint(20) unsigned NOT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `intermediate_mold_intermediate_code_blister_mold_id_unique` (`intermediate_code`,`blister_mold_id`),
  KEY `intermediate_mold_blister_mold_id_foreign` (`blister_mold_id`),
  KEY `intermediate_mold_intermediate_code_index` (`intermediate_code`),
  CONSTRAINT `intermediate_mold_blister_mold_id_foreign` FOREIGN KEY (`blister_mold_id`) REFERENCES `blister_mold` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `inventory_backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_backups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_list_id` bigint(20) DEFAULT NULL,
  `backup_name` varchar(255) DEFAULT NULL,
  `mat_id` varchar(50) NOT NULL,
  `grn_no` varchar(100) DEFAULT NULL,
  `mfg_batch_no` varchar(100) DEFAULT NULL,
  `ar_no` varchar(100) DEFAULT NULL,
  `expiry_date` varchar(255) DEFAULT NULL,
  `retest_date` varchar(255) DEFAULT NULL,
  `mat_uom` varchar(20) DEFAULT NULL,
  `grn_sts` varchar(50) DEFAULT NULL,
  `mfg` varchar(255) DEFAULT NULL,
  `qc_sts` varchar(50) DEFAULT NULL,
  `receipt_quantity` decimal(18,4) DEFAULT 0.0000,
  `total_qty` decimal(18,4) DEFAULT 0.0000,
  `warehouse_list` mediumtext DEFAULT NULL,
  `coa_list` mediumtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `login_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `userName` varchar(60) NOT NULL COMMENT 'Tên đăng nhập đã nhập (kể cả không tồn tại)',
  `status` varchar(20) NOT NULL COMMENT 'success | failed | locked | pwchange',
  `reason` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `browser` varchar(60) DEFAULT NULL,
  `platform` varchar(60) DEFAULT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `login_at` timestamp NULL DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL COMMENT 'Lần thao tác gần nhất trong phiên',
  `logout_at` timestamp NULL DEFAULT NULL,
  `logout_type` varchar(20) DEFAULT NULL COMMENT 'manual',
  PRIMARY KEY (`id`),
  KEY `login_histories_user_id_index` (`user_id`),
  KEY `login_histories_username_index` (`userName`),
  KEY `login_histories_status_index` (`status`),
  KEY `login_histories_ip_address_index` (`ip_address`),
  KEY `login_histories_session_id_index` (`session_id`),
  KEY `login_histories_login_at_index` (`login_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `maintenance_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maintenance_category` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code_room_id` varchar(50) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `room_id` mediumint(8) unsigned NOT NULL,
  `quota` varchar(255) NOT NULL,
  `note` varchar(255) NOT NULL,
  `is_HVAC` tinyint(1) NOT NULL DEFAULT 0,
  `deparment_code` varchar(5) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `maintenance_category_code_room_id_unique` (`code_room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `market`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `market` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_eu` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `market_code_unique` (`code`),
  UNIQUE KEY `market_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `market_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `market_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `market_id` bigint(20) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `is_eu` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `material_source_warning`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_source_warning` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `intermediate_code` varchar(20) NOT NULL,
  `material_code` varchar(50) DEFAULT NULL,
  `material_name` varchar(255) DEFAULT NULL,
  `bom_revision` smallint(5) unsigned DEFAULT NULL,
  `note` text DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `msw_intermediate_code` (`intermediate_code`),
  KEY `msw_material_code` (`material_code`),
  KEY `msw_matrix_lookup` (`deparment_code`,`intermediate_code`,`material_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `material_source_warning_market`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_source_warning_market` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `warning_id` bigint(20) unsigned NOT NULL,
  `market_id` bigint(20) unsigned NOT NULL,
  `channel` varchar(50) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `msw_market_unique` (`warning_id`,`market_id`,`channel`),
  CONSTRAINT `msw_market_warning_fk` FOREIGN KEY (`warning_id`) REFERENCES `material_source_warning` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `material_source_warning_room`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_source_warning_room` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `warning_id` bigint(20) unsigned NOT NULL,
  `stage_code` smallint(5) unsigned NOT NULL,
  `room_code` varchar(20) NOT NULL,
  `reminder` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `msw_room_unique` (`warning_id`,`stage_code`,`room_code`),
  CONSTRAINT `msw_room_warning_fk` FOREIGN KEY (`warning_id`) REFERENCES `material_source_warning` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notification_recipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_recipients` (
  `notification_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`notification_id`,`user_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_is_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` bigint(20) unsigned NOT NULL,
  `activity_type` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `url` text DEFAULT NULL,
  `modal_content_extend` longtext DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sender` (`sender_id`),
  KEY `idx_reference` (`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `off_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `off_days` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `off_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `off_date` (`off_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `off_days_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `off_days_flags` (
  `id` int(10) unsigned NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'Tên cờ: Nghỉ Lễ, Bảo Trì...',
  `color` varchar(50) DEFAULT 'bg-danger' COMMENT 'Màu nền bootstrap',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `overtime_approval_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `overtime_approval_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reported_date` date NOT NULL,
  `production_code` varchar(255) NOT NULL,
  `group_code` varchar(255) DEFAULT NULL,
  `approved_hours` decimal(8,2) NOT NULL DEFAULT 0.00,
  `approved_persons` int(11) NOT NULL DEFAULT 0,
  `previous_hours` decimal(8,2) NOT NULL DEFAULT 0.00,
  `previous_persons` int(11) NOT NULL DEFAULT 0,
  `groups_detail` text DEFAULT NULL,
  `approved_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `overtime_approval_logs_lookup` (`reported_date`,`production_code`,`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `overtime_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `overtime_approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reported_date` date NOT NULL,
  `production_code` varchar(255) NOT NULL,
  `group_code` varchar(255) DEFAULT NULL,
  `approved_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `approved_hours` decimal(8,2) NOT NULL,
  `approved_persons` int(11) NOT NULL,
  `groups_detail` text DEFAULT NULL,
  `has_baseline` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `overtime_approvals_unique` (`reported_date`,`production_code`,`group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `overtime_policies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `overtime_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `production_code` varchar(50) NOT NULL COMMENT 'Mã phân xưởng (VD: PXV1)',
  `group_id` int(11) DEFAULT NULL COMMENT 'Mã tổ, null nếu áp dụng cho toàn xưởng',
  `max_personnel_per_day` int(11) NOT NULL DEFAULT 0 COMMENT 'Số người tối đa tăng ca/ngày',
  `max_hours_per_day` double NOT NULL DEFAULT 0 COMMENT 'Số giờ tối đa tăng ca/ngày',
  `active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Trạng thái: 1=đang áp dụng, 0=lịch sử',
  `created_by` varchar(100) DEFAULT NULL COMMENT 'Người thiết lập (Username)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `overtime_policies_production_code_active_index` (`production_code`,`active`),
  KEY `overtime_policies_production_code_group_id_active_index` (`production_code`,`group_id`,`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `packaging_issuance_date`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `packaging_issuance_date` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_plane_id` bigint(20) NOT NULL,
  `receive_packaging_date` datetime DEFAULT NULL,
  `type_packaging` tinyint(4) NOT NULL COMMENT '0: loại BB Sơ Cấp, 1: loại BB Thứ Cấp',
  `ver` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permission_group` smallint(5) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_list`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_list` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `month` smallint(5) unsigned NOT NULL,
  `year` varchar(4) DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `type` tinyint(1) NOT NULL,
  `prepared_by` varchar(100) NOT NULL,
  `send` tinyint(1) NOT NULL,
  `send_by` varchar(100) DEFAULT NULL,
  `send_date` date DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_list_id` int(10) unsigned NOT NULL,
  `product_caterogy_id` int(10) unsigned NOT NULL,
  `level` tinyint(4) NOT NULL,
  `batch` varchar(100) NOT NULL,
  `actual_batch` varchar(100) DEFAULT NULL,
  `order_number_R1` varchar(20) DEFAULT NULL,
  `order_number_R2` varchar(20) DEFAULT NULL,
  `promotional_products` tinyint(1) NOT NULL DEFAULT 0,
  `expected_date` date NOT NULL,
  `expected_date_change` double NOT NULL DEFAULT 0,
  `responsed_date` date DEFAULT NULL,
  `responsed_date_change` tinyint(1) NOT NULL DEFAULT 0,
  `actual_KCS` date DEFAULT NULL,
  `is_val` tinyint(1) NOT NULL DEFAULT 0,
  `code_val` varchar(10) DEFAULT NULL,
  `additional` tinyint(1) NOT NULL DEFAULT 0,
  `excess_pro_return_lot` tinyint(1) NOT NULL DEFAULT 0,
  `is_validation_tracking` tinyint(1) NOT NULL DEFAULT 0,
  `after_weigth_date` date DEFAULT NULL,
  `parkaging_before_date` date DEFAULT NULL,
  `after_parkaging_date` date DEFAULT NULL,
  `expired_packing_date` date DEFAULT NULL,
  `preperation_before_date` date DEFAULT NULL,
  `blending_before_date` date DEFAULT NULL,
  `forming_before_date` date DEFAULT NULL,
  `coating_before_date` date DEFAULT NULL,
  `allow_weight_before_date` date DEFAULT NULL,
  `expired_material_date` date DEFAULT NULL,
  `material_source_id` int(10) unsigned DEFAULT NULL,
  `only_parkaging` tinyint(1) NOT NULL DEFAULT 0,
  `percent_parkaging` double NOT NULL,
  `main_parkaging_id` int(10) unsigned DEFAULT NULL,
  `number_parkaging` int(10) unsigned NOT NULL DEFAULT 1,
  `note` text DEFAULT NULL,
  `pro_feedback` varchar(255) DEFAULT NULL,
  `qc_feedback` varchar(255) DEFAULT NULL,
  `en_feedback` varchar(255) DEFAULT NULL,
  `qa_feedback` varchar(255) DEFAULT NULL,
  `has_BMR` tinyint(1) NOT NULL DEFAULT 0,
  `has_BPR` tinyint(1) NOT NULL DEFAULT 1,
  `actual_record` tinyint(1) NOT NULL DEFAULT 0,
  `actual_CoA_date` date DEFAULT NULL,
  `actual_record_date` date DEFAULT NULL,
  `has_punch_die_mold` tinyint(1) NOT NULL DEFAULT 0,
  `qa_feedback_by` varchar(100) DEFAULT NULL,
  `qa_feedback_date` datetime DEFAULT NULL,
  `qc_feedback_by` varchar(100) DEFAULT NULL,
  `qc_feedback_date` datetime DEFAULT NULL,
  `pro_feedback_by` varchar(100) DEFAULT NULL,
  `pro_feedback_date` datetime DEFAULT NULL,
  `en_feedback_by` varchar(100) DEFAULT NULL,
  `en_feedback_date` datetime DEFAULT NULL,
  `kcs_record_by` varchar(100) DEFAULT NULL,
  `kcs_record_date` datetime DEFAULT NULL,
  `accept_expectedDate_by` varchar(100) DEFAULT NULL,
  `accept_expectedDate_date` timestamp NULL DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `cancel` tinyint(1) NOT NULL DEFAULT 0,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_by` varchar(100) DEFAULT NULL,
  `order_date` datetime DEFAULT NULL,
  `weighed` tinyint(1) NOT NULL DEFAULT 0,
  `selected` tinyint(1) NOT NULL DEFAULT 1,
  `create_at_order_number` datetime DEFAULT NULL,
  `create_by_order_number` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pm_planlist` (`plan_list_id`),
  KEY `idx_pm_product` (`product_caterogy_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_bom_version`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_bom_version` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `order_number` varchar(20) DEFAULT NULL,
  `btp_code` varchar(40) DEFAULT NULL,
  `btp_version` varchar(20) DEFAULT NULL,
  `tp_code` varchar(40) DEFAULT NULL,
  `tp_version` varchar(20) DEFAULT NULL,
  `captured_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_bom_version_plan_master` (`plan_master_id`),
  CONSTRAINT `fk_pm_bom_version_plan_master_id` FOREIGN KEY (`plan_master_id`) REFERENCES `plan_master` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_coc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_coc` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `coc_date` date DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_master_coc_plan_master_id_unique` (`plan_master_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_coc_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_coc_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `field` varchar(50) NOT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `plan_master_coc_history_plan_master_id_index` (`plan_master_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_list_id` int(10) unsigned NOT NULL,
  `product_caterogy_id` int(10) unsigned NOT NULL,
  `plan_master_id` int(10) unsigned NOT NULL,
  `version` tinyint(4) NOT NULL,
  `level` tinyint(4) DEFAULT NULL,
  `batch` varchar(100) NOT NULL,
  `actual_batch` varchar(100) DEFAULT NULL,
  `expected_date` date NOT NULL,
  `is_val` tinyint(1) NOT NULL DEFAULT 0,
  `is_validation_tracking` tinyint(1) NOT NULL DEFAULT 0,
  `after_weigth_date` date DEFAULT NULL,
  `before_weigth_date` date DEFAULT NULL,
  `after_parkaging_date` date DEFAULT NULL,
  `before_parkaging_date` date DEFAULT NULL,
  `allow_weight_before_date` date DEFAULT NULL,
  `expired_material_date` date DEFAULT NULL,
  `preperation_before_date` date DEFAULT NULL,
  `blending_before_date` date DEFAULT NULL,
  `forming_before_date` date DEFAULT NULL,
  `coating_before_date` date DEFAULT NULL,
  `material_source_id` int(10) unsigned DEFAULT NULL,
  `only_parkaging` tinyint(1) NOT NULL DEFAULT 0,
  `percent_parkaging` double NOT NULL DEFAULT 1,
  `number_parkaging` int(10) unsigned DEFAULT NULL,
  `note` text NOT NULL,
  `reason` varchar(255) NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expired_packing_date` date DEFAULT NULL,
  `parkaging_before_date` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_infor_parkaging`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_infor_parkaging` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `plan_list_id` int(10) unsigned NOT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT 0,
  `PO_no` varchar(50) DEFAULT NULL COMMENT 'Số PO',
  `primary_sample` text DEFAULT NULL,
  `secondary_sample` text DEFAULT NULL,
  `Reason` varchar(255) DEFAULT NULL COMMENT 'Lý do',
  `sampled_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `ever_locked` tinyint(1) NOT NULL DEFAULT 0,
  `locked_by` varchar(100) DEFAULT NULL,
  `locked_at` timestamp NULL DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_infor_parkaging_plan_master` (`plan_master_id`),
  KEY `pm_infor_parkaging_plan_list` (`plan_list_id`),
  CONSTRAINT `fk_pm_infor_parkaging_plan_master_id` FOREIGN KEY (`plan_master_id`) REFERENCES `plan_master` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_infor_parkaging_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_infor_parkaging_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `infor_parkaging_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(20) NOT NULL,
  `field` varchar(50) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pm_infor_parkaging_history_plan_master` (`plan_master_id`,`id`),
  KEY `pm_infor_parkaging_history_parkaging` (`infor_parkaging_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_kcs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_kcs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `record_received_date` date DEFAULT NULL,
  `reader` varchar(100) DEFAULT NULL,
  `record_done_date` date DEFAULT NULL,
  `stock_in_qty` bigint(20) unsigned DEFAULT NULL,
  `kcs_date` date DEFAULT NULL,
  `coatp_number` varchar(50) DEFAULT NULL,
  `coatp_received_date` date DEFAULT NULL,
  `dr_ir` varchar(100) DEFAULT NULL,
  `dr_ir_approval_date` date DEFAULT NULL,
  `oos` varchar(100) DEFAULT NULL,
  `oos_approval_date` date DEFAULT NULL,
  `dr_ir_kcq_approval_date` date DEFAULT NULL,
  `opv_pvr_approval_date` date DEFAULT NULL,
  `kcs_queue_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `eligible_date` date DEFAULT NULL,
  `completion_days` int(11) DEFAULT NULL,
  `bottleneck` varchar(50) DEFAULT NULL,
  `kcs_pending` int(11) DEFAULT NULL,
  `kcs_year` smallint(5) unsigned DEFAULT NULL,
  `kcs_month` tinyint(3) unsigned DEFAULT NULL,
  `result` varchar(20) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_kcs_plan_master` (`plan_master_id`),
  KEY `pm_kcs_year_month` (`kcs_year`,`kcs_month`),
  KEY `pm_kcs_result` (`result`),
  CONSTRAINT `fk_pm_kcs_plan_master_id` FOREIGN KEY (`plan_master_id`) REFERENCES `plan_master` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_kcs_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_kcs_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `kcs_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(20) NOT NULL,
  `field` varchar(40) NOT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pm_kcs_history_plan_master` (`plan_master_id`,`id`),
  KEY `pm_kcs_history_kcs` (`kcs_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `material_packaging_code` varchar(50) NOT NULL,
  `Revno` tinyint(3) unsigned NOT NULL,
  `material_packaging_type` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=material,1=packaging',
  `qty` decimal(15,6) NOT NULL DEFAULT 0.000000,
  `unit_bom` varchar(20) DEFAULT NULL,
  `MaterialName` text DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `created_by` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pmm_packcode` (`material_packaging_code`),
  KEY `idx_pmm_planid` (`plan_master_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plan_master_proposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_master_proposals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` int(10) unsigned NOT NULL,
  `type` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `field_name` varchar(255) DEFAULT NULL,
  `old_date` date DEFAULT NULL,
  `new_date` date DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `product_name`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_name` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `shortName` varchar(255) NOT NULL,
  `productType` varchar(100) NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `prepareBy` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_name_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `product_name_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_name_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_name_id` bigint(20) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `shortName` varchar(255) DEFAULT NULL,
  `productType` varchar(255) DEFAULT NULL,
  `deparment_code` varchar(255) DEFAULT NULL,
  `prepareBy` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `production`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(5) NOT NULL,
  `create_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `publication_tracking_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publication_tracking_detail` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period_id` bigint(20) unsigned NOT NULL,
  `category_type` varchar(3) NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `code` varchar(40) NOT NULL,
  `process_code` varchar(40) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `batch_size` varchar(100) DEFAULT NULL,
  `dosage_name` varchar(100) DEFAULT NULL,
  `market` varchar(100) DEFAULT NULL,
  `specification` varchar(255) DEFAULT NULL,
  `pharmacist_id` bigint(20) unsigned DEFAULT NULL,
  `pharmacist_name` varchar(255) DEFAULT NULL,
  `decision` tinyint(1) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `pharmacist_opinion` text DEFAULT NULL,
  `opinion_by` varchar(100) DEFAULT NULL,
  `opinion_at` timestamp NULL DEFAULT NULL,
  `ready` tinyint(1) NOT NULL DEFAULT 0,
  `ready_by` varchar(100) DEFAULT NULL,
  `ready_at` timestamp NULL DEFAULT NULL,
  `decision_by` varchar(100) DEFAULT NULL,
  `decision_at` timestamp NULL DEFAULT NULL,
  `result_by` varchar(100) DEFAULT NULL,
  `result_at` timestamp NULL DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pt_detail_period_category` (`period_id`,`category_type`,`category_id`),
  KEY `pt_detail_period_type` (`period_id`,`category_type`),
  CONSTRAINT `fk_pt_detail_period_id` FOREIGN KEY (`period_id`) REFERENCES `publication_tracking_period` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `publication_tracking_period`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publication_tracking_period` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `year` smallint(5) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Đang mở',
  `note` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pt_period_dept_year_month` (`deparment_code`,`year`,`month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `publication_tracking_task`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publication_tracking_task` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period_id` bigint(20) unsigned NOT NULL,
  `content` text NOT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_task_period` (`period_id`),
  CONSTRAINT `fk_pt_task_period_id` FOREIGN KEY (`period_id`) REFERENCES `publication_tracking_period` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `publication_tracking_task_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publication_tracking_task_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `period_id` bigint(20) unsigned NOT NULL,
  `action` varchar(20) NOT NULL,
  `old_content` text DEFAULT NULL,
  `new_content` text DEFAULT NULL,
  `detail_id` bigint(20) unsigned DEFAULT NULL,
  `detail_code` varchar(40) DEFAULT NULL,
  `affected_count` smallint(5) unsigned DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_task_history_task` (`task_id`,`id`),
  KEY `pt_task_history_period` (`period_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `publication_tracking_task_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publication_tracking_task_item` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `detail_id` bigint(20) unsigned NOT NULL,
  `moved_to_period_id` bigint(20) unsigned DEFAULT NULL,
  `moved_to_item_id` bigint(20) unsigned DEFAULT NULL,
  `moved_at` timestamp NULL DEFAULT NULL,
  `moved_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pt_task_item_task_detail` (`task_id`,`detail_id`),
  KEY `pt_task_item_detail` (`detail_id`),
  KEY `pt_task_item_moved_period` (`moved_to_period_id`),
  CONSTRAINT `fk_pt_task_item_detail_id` FOREIGN KEY (`detail_id`) REFERENCES `publication_tracking_detail` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pt_task_item_task_id` FOREIGN KEY (`task_id`) REFERENCES `publication_tracking_task` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `push_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `push_subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subscribable_type` varchar(255) NOT NULL,
  `subscribable_id` bigint(20) unsigned NOT NULL,
  `endpoint` varchar(500) NOT NULL,
  `public_key` varchar(255) DEFAULT NULL,
  `auth_token` varchar(255) DEFAULT NULL,
  `content_encoding` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `endpoint` (`endpoint`),
  KEY `push_subscriptions_subscribable_morph_idx` (`subscribable_type`,`subscribable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quarantine_room`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quarantine_room` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quota` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `process_code` varchar(50) NOT NULL,
  `intermediate_code` varchar(20) NOT NULL,
  `finished_product_code` varchar(20) NOT NULL,
  `room_id` int(10) unsigned NOT NULL,
  `p_time` varchar(255) NOT NULL,
  `m_time` varchar(255) NOT NULL,
  `C1_time` varchar(255) NOT NULL,
  `C2_time` varchar(255) NOT NULL,
  `campaign_index` float unsigned DEFAULT 1,
  `stage_code` smallint(5) unsigned NOT NULL,
  `weigh_index` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `maxofbatch_campaign` smallint(5) unsigned NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `tank` tinyint(1) NOT NULL DEFAULT 0,
  `is_surplus_recovery` tinyint(1) NOT NULL DEFAULT 0,
  `keep_dry` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quota_process_code_unique` (`process_code`),
  UNIQUE KEY `uq_intermediate_finished_room_stage_code` (`intermediate_code`,`finished_product_code`,`room_id`,`stage_code`,`weigh_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quota_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quota_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quota_id` int(10) unsigned NOT NULL,
  `process_code` varchar(50) NOT NULL,
  `intermediate_code` varchar(20) NOT NULL,
  `finished_product_code` varchar(20) NOT NULL,
  `room_id` int(10) unsigned NOT NULL,
  `p_time` varchar(255) NOT NULL,
  `m_time` varchar(255) NOT NULL,
  `C1_time` varchar(255) NOT NULL,
  `C2_time` varchar(255) NOT NULL,
  `stage_code` smallint(5) unsigned NOT NULL,
  `maxofbatch_campaign` smallint(5) unsigned NOT NULL,
  `note` varchar(255) NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quota_history_process_code_unique` (`process_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quota_maintenance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quota_maintenance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inst_id` varchar(255) NOT NULL,
  `parent_eqp_id` varchar(255) DEFAULT NULL,
  `inst_name` varchar(255) DEFAULT NULL,
  `Eqp_name` varchar(255) DEFAULT NULL,
  `exe_time` varchar(255) NOT NULL,
  `Inst_sch_type` varchar(20) DEFAULT NULL,
  `block` varchar(50) DEFAULT NULL,
  `is_HVAC` tinyint(1) NOT NULL DEFAULT 0,
  `deparment_code` varchar(5) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quota_maintenance_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quota_maintenance_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `inst_id` varchar(255) DEFAULT NULL,
  `parent_eqp_id` varchar(255) DEFAULT NULL,
  `inst_name` varchar(255) DEFAULT NULL,
  `Eqp_name` varchar(255) DEFAULT NULL,
  `exe_time` varchar(255) DEFAULT NULL,
  `Inst_sch_type` varchar(255) DEFAULT NULL,
  `block` varchar(255) DEFAULT NULL,
  `is_HVAC` tinyint(1) DEFAULT NULL,
  `deparment_code` varchar(255) DEFAULT NULL,
  `active` tinyint(1) DEFAULT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `created_time` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quota_maintenance_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quota_maintenance_rooms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quota_maintenance_id` bigint(20) unsigned NOT NULL,
  `room_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quota_maintenance_rooms_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quota_maintenance_rooms_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `history_id` bigint(20) unsigned NOT NULL,
  `quota_maintenance_id` bigint(20) unsigned NOT NULL,
  `room_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reason`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reason` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `created_by` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `receive_packaging_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receive_packaging_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permission` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `main_equiment_name` varchar(100) DEFAULT NULL,
  `capacity` float DEFAULT NULL,
  `stage` varchar(50) NOT NULL,
  `stage_code` smallint(5) unsigned NOT NULL,
  `blister_type_code` tinyint(4) DEFAULT NULL,
  `require_mold` tinyint(1) NOT NULL DEFAULT 0,
  `sheet_1` tinyint(1) NOT NULL DEFAULT 1,
  `sheet_2` tinyint(1) NOT NULL DEFAULT 1,
  `sheet_3` tinyint(1) NOT NULL DEFAULT 1,
  `sheet_regular` tinyint(1) NOT NULL DEFAULT 0,
  `production_group` varchar(50) NOT NULL,
  `group_code` tinyint(3) unsigned NOT NULL,
  `number_of_employes_on_sheet1` tinyint(4) DEFAULT 1,
  `number_of_employes_on_sheet2` tinyint(4) DEFAULT 1,
  `number_of_employes_on_sheet3` tinyint(4) DEFAULT 1,
  `number_of_employes_on_sheet4` tinyint(4) DEFAULT 1,
  `number_of_employes_on_sheet_regular` tinyint(4) DEFAULT 1,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `order_by` tinyint(4) DEFAULT NULL,
  `AHU_group` tinyint(3) unsigned DEFAULT NULL,
  `only_maintenance` tinyint(1) NOT NULL DEFAULT 0,
  `max_parallel` tinyint(4) NOT NULL DEFAULT 1,
  `secondary_online` tinyint(1) NOT NULL DEFAULT 1,
  `receive_with_primary` tinyint(1) NOT NULL DEFAULT 0,
  `print_packaging` tinyint(1) NOT NULL DEFAULT 0,
  `deparment_code` varchar(5) NOT NULL,
  `prepareBy` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `main_equiment_name` varchar(255) DEFAULT NULL,
  `capacity` double DEFAULT NULL,
  `stage` varchar(255) DEFAULT NULL,
  `stage_code` smallint(6) DEFAULT NULL,
  `blister_type_code` tinyint(4) DEFAULT NULL,
  `sheet_1` tinyint(4) DEFAULT NULL,
  `sheet_2` tinyint(4) DEFAULT NULL,
  `sheet_3` tinyint(4) DEFAULT NULL,
  `sheet_regular` tinyint(4) DEFAULT NULL,
  `production_group` varchar(255) DEFAULT NULL,
  `group_code` tinyint(4) DEFAULT NULL,
  `number_of_employes_on_sheet1` tinyint(4) DEFAULT NULL,
  `number_of_employes_on_sheet2` tinyint(4) DEFAULT NULL,
  `number_of_employes_on_sheet3` tinyint(4) DEFAULT NULL,
  `number_of_employes_on_sheet4` tinyint(4) DEFAULT NULL,
  `number_of_employes_on_sheet_regular` tinyint(4) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `order_by` tinyint(4) DEFAULT NULL,
  `AHU_group` tinyint(4) DEFAULT NULL,
  `only_maintenance` tinyint(4) DEFAULT NULL,
  `max_parallel` tinyint(4) NOT NULL DEFAULT 1,
  `print_packaging` tinyint(1) DEFAULT NULL,
  `deparment_code` varchar(255) DEFAULT NULL,
  `prepareBy` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_room_id` bigint(20) unsigned NOT NULL,
  `target_room_id` bigint(20) unsigned NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_links_source_room_id_foreign` (`source_room_id`),
  KEY `room_links_target_room_id_foreign` (`target_room_id`),
  CONSTRAINT `room_links_source_room_id_foreign` FOREIGN KEY (`source_room_id`) REFERENCES `room` (`id`) ON DELETE CASCADE,
  CONSTRAINT `room_links_target_room_id_foreign` FOREIGN KEY (`target_room_id`) REFERENCES `room` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_sheet`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_sheet` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` smallint(5) unsigned NOT NULL,
  `capacity` float DEFAULT NULL,
  `reported_week` tinyint(3) unsigned NOT NULL,
  `reported_year` varchar(4) NOT NULL,
  `shift` tinyint(3) unsigned DEFAULT NULL,
  `day_in_week` tinyint(3) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_sheet_month`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_sheet_month` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` smallint(5) unsigned NOT NULL,
  `capacity` float DEFAULT NULL,
  `reported_month` tinyint(3) unsigned NOT NULL,
  `reported_year` varchar(4) NOT NULL,
  `shift` tinyint(3) unsigned DEFAULT 3,
  `day_in_month` tinyint(3) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_source`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_source` (
  `intermediate_code` varchar(30) NOT NULL,
  `room_id` bigint(20) unsigned NOT NULL,
  `source_id` bigint(20) unsigned NOT NULL,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`room_id`,`source_id`,`intermediate_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_status` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned NOT NULL,
  `status` tinyint(3) unsigned DEFAULT NULL,
  `in_production` varchar(255) DEFAULT NULL,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `step_batch` varchar(10) DEFAULT NULL,
  `sheet` varchar(10) DEFAULT NULL,
  `notification` varchar(255) DEFAULT NULL,
  `is_daily_report` tinyint(1) NOT NULL DEFAULT 0,
  `from_execution` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = tạo từ trang Thực Thi Sản Xuất: Báo cáo ngày không được sửa/xóa',
  `deparment_code` varchar(5) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `room_status_notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_status_notification` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `notification` varchar(255) DEFAULT NULL,
  `group_code` tinyint(4) DEFAULT NULL,
  `deparment_code` varchar(55) NOT NULL,
  `durability` datetime NOT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schedule`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schedule` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned NOT NULL,
  `plan_stage_code` varchar(255) NOT NULL,
  `title` text NOT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `employee` varchar(255) NOT NULL,
  `duration` double NOT NULL,
  `finished` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `prepare_by` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schedule_reroute_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schedule_reroute_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deparment_code` varchar(5) NOT NULL,
  `realtime_reroute` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `schedule_reroute_settings_deparment_code_unique` (`deparment_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `imported_id` bigint(20) unsigned NOT NULL,
  `ins_Id` bigint(20) unsigned NOT NULL,
  `startDate` datetime NOT NULL,
  `endDate` datetime NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `analyst` varchar(100) NOT NULL,
  `finished` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `scheduling_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scheduling_locks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deparment_code` varchar(10) NOT NULL,
  `is_scheduling` tinyint(1) NOT NULL DEFAULT 0,
  `started_by` varchar(255) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `manual_locked` tinyint(1) NOT NULL DEFAULT 0,
  `manual_by` varchar(255) DEFAULT NULL,
  `manual_at` datetime DEFAULT NULL,
  `manual_active_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scheduling_locks_deparment_code_unique` (`deparment_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `source_material`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `source_material` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `intermediate_code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `source_material_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `source_material_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_material_id` bigint(20) NOT NULL,
  `intermediate_code` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepared_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `specification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `specification` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `specification_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `specification_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `specification_id` bigint(20) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` smallint(5) unsigned NOT NULL,
  `name` varchar(50) NOT NULL,
  `type` tinyint(4) DEFAULT NULL,
  `create_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_groups_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_groups_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_group_id` bigint(20) NOT NULL,
  `code` smallint(6) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `type` tinyint(4) DEFAULT NULL,
  `create_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_plan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_plan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_list_id` int(10) unsigned NOT NULL,
  `plan_master_id` int(10) unsigned NOT NULL,
  `product_caterogy_id` int(10) unsigned NOT NULL,
  `blister_mold_id` mediumint(9) DEFAULT NULL,
  `predecessor_code` varchar(20) DEFAULT NULL,
  `code` varchar(512) DEFAULT NULL,
  `nextcessor_code` varchar(20) DEFAULT NULL,
  `campaign_code` varchar(100) DEFAULT NULL,
  `order_by` int(10) unsigned DEFAULT NULL,
  `order_by_line` int(10) unsigned DEFAULT NULL,
  `clearning_validation` tinyint(1) NOT NULL DEFAULT 0,
  `schedualed` tinyint(1) NOT NULL DEFAULT 0,
  `not_schedule` tinyint(1) NOT NULL DEFAULT 0,
  `finished` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `stage_code` tinyint(4) NOT NULL,
  `weigh_index` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `weigh_name` varchar(100) DEFAULT NULL,
  `title` varchar(2048) DEFAULT NULL,
  `first_in_campaign` tinyint(1) NOT NULL DEFAULT 0,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `resourceId` int(10) unsigned DEFAULT NULL,
  `accept_quarantine` double NOT NULL DEFAULT 0,
  `required_room_code` varchar(50) DEFAULT NULL,
  `title_clearning` varchar(512) DEFAULT 'VS',
  `start_clearning` datetime DEFAULT NULL,
  `end_clearning` datetime DEFAULT NULL,
  `scheduling_direction` tinyint(1) DEFAULT NULL,
  `tank` tinyint(1) NOT NULL DEFAULT 0,
  `keep_dry` tinyint(1) NOT NULL DEFAULT 0,
  `immediately` tinyint(1) NOT NULL DEFAULT 0,
  `submit` tinyint(1) NOT NULL DEFAULT 0,
  `AHU_group` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `quarantine_time` double DEFAULT NULL,
  `schedualed_by` varchar(512) DEFAULT NULL,
  `schedualed_at` datetime DEFAULT NULL,
  `actual_start` datetime DEFAULT NULL,
  `actual_end` datetime DEFAULT NULL,
  `actual_start_clearning` datetime DEFAULT NULL,
  `actual_end_clearning` datetime DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `yields` double DEFAULT NULL,
  `yields_batch_qty` float DEFAULT NULL,
  `number_of_boxes` int(10) unsigned DEFAULT NULL,
  `Theoretical_yields` float unsigned DEFAULT NULL,
  `Theoretical_yields_qty` int(11) DEFAULT NULL,
  `quarantine_room_code` varchar(10) DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `weighed` tinyint(1) NOT NULL DEFAULT 0,
  `selected` tinyint(1) NOT NULL DEFAULT 1,
  `created_date` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `finished_date` datetime DEFAULT NULL,
  `finished_by` varchar(100) DEFAULT NULL,
  `quarantined_by` varchar(100) DEFAULT NULL,
  `quarantined_date` datetime DEFAULT NULL,
  `receive_packaging_date` date DEFAULT NULL,
  `received` tinyint(1) NOT NULL DEFAULT 0,
  `receive_second_packaging_date` date DEFAULT NULL,
  `received_second_packaging` tinyint(1) NOT NULL DEFAULT 0,
  `packaging_confirm_by` varchar(100) DEFAULT NULL,
  `packaging_confirm_date` datetime DEFAULT NULL,
  `second_packaging_confirm_by` varchar(100) DEFAULT NULL,
  `second_packaging_confirm_date` datetime DEFAULT NULL,
  `overlap` tinyint(1) NOT NULL DEFAULT 0,
  `comfirm_of_lead` tinyint(4) NOT NULL DEFAULT 0,
  `comfirm_of_lead_by` varchar(100) DEFAULT NULL,
  `comfirm_of_lead_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_finished` (`finished`),
  KEY `idx_department` (`deparment_code`),
  KEY `idx_plan_master` (`plan_master_id`),
  KEY `idx_stage_code` (`stage_code`),
  KEY `idx_start` (`start`),
  KEY `idx_start_end` (`start`,`end`),
  KEY `idx_start_end_cleaning` (`start_clearning`,`end_clearning`),
  KEY `idx_code` (`code`),
  KEY `idx_nextcessor_code` (`nextcessor_code`),
  KEY `idx_predecessor_code` (`predecessor_code`),
  KEY `idx_sp_resource_actual` (`resourceId`,`actual_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_plan_bkc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_plan_bkc` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_list_id` int(10) unsigned NOT NULL,
  `plan_master_id` int(10) unsigned NOT NULL,
  `product_caterogy_id` int(10) unsigned NOT NULL,
  `predecessor_code` varchar(20) DEFAULT NULL,
  `nextcessor_code` varchar(20) DEFAULT NULL,
  `campaign_code` varchar(100) DEFAULT NULL,
  `code` varchar(512) DEFAULT NULL,
  `order_by` int(10) unsigned DEFAULT NULL,
  `order_by_line` int(10) unsigned DEFAULT NULL,
  `clearning_validation` tinyint(1) NOT NULL DEFAULT 0,
  `schedualed` tinyint(1) NOT NULL DEFAULT 0,
  `finished` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `stage_code` tinyint(4) NOT NULL,
  `title` varchar(2048) DEFAULT NULL,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `resourceId` int(10) unsigned DEFAULT NULL,
  `required_room_code` varchar(50) DEFAULT NULL,
  `title_clearning` varchar(512) DEFAULT 'VS',
  `start_clearning` datetime DEFAULT NULL,
  `end_clearning` datetime DEFAULT NULL,
  `scheduling_direction` tinyint(1) DEFAULT NULL,
  `tank` tinyint(1) NOT NULL DEFAULT 0,
  `keep_dry` tinyint(1) NOT NULL DEFAULT 0,
  `immediately` tinyint(1) NOT NULL DEFAULT 0,
  `submit` tinyint(1) NOT NULL DEFAULT 0,
  `AHU_group` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `quarantine_time` double DEFAULT NULL,
  `schedualed_by` varchar(512) DEFAULT NULL,
  `schedualed_at` datetime DEFAULT NULL,
  `actual_start` datetime DEFAULT NULL,
  `actual_end` datetime DEFAULT NULL,
  `actual_start_clearning` datetime DEFAULT NULL,
  `actual_end_clearning` datetime DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `yields` double DEFAULT NULL,
  `yields_batch_qty` float DEFAULT NULL,
  `number_of_boxes` int(10) unsigned DEFAULT NULL,
  `Theoretical_yields` float unsigned DEFAULT NULL,
  `quarantine_room_code` varchar(10) DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `created_date` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `finished_date` datetime DEFAULT NULL,
  `finished_by` varchar(100) DEFAULT NULL,
  `quarantined_by` varchar(100) DEFAULT NULL,
  `quarantined_date` datetime DEFAULT NULL,
  `stage_plan_id` int(10) unsigned NOT NULL,
  `bkc_code` varchar(30) NOT NULL,
  `blister_mold_id` mediumint(8) unsigned DEFAULT NULL,
  `first_in_campaign` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_finished` (`finished`),
  KEY `idx_department` (`deparment_code`),
  KEY `idx_plan_master` (`plan_master_id`),
  KEY `idx_stage_code` (`stage_code`),
  KEY `idx_start` (`start`),
  KEY `idx_start_end` (`start`,`end`),
  KEY `idx_start_end_cleaning` (`start_clearning`,`end_clearning`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_plan_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_plan_history` (
  `stage_plan_id` bigint(20) NOT NULL,
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plan_list_id` int(10) unsigned DEFAULT NULL,
  `plan_master_id` int(10) unsigned DEFAULT NULL,
  `product_caterogy_id` int(10) unsigned DEFAULT NULL,
  `campaign_code` varchar(100) DEFAULT NULL,
  `code` varchar(512) DEFAULT NULL,
  `order_by` int(10) unsigned DEFAULT NULL,
  `schedualed` tinyint(1) NOT NULL DEFAULT 0,
  `stage_code` tinyint(4) DEFAULT NULL,
  `title` varchar(2048) DEFAULT NULL,
  `start` datetime DEFAULT NULL,
  `end` datetime DEFAULT NULL,
  `resourceId` int(10) unsigned DEFAULT NULL,
  `title_clearning` varchar(512) DEFAULT NULL,
  `start_clearning` datetime DEFAULT NULL,
  `end_clearning` datetime DEFAULT NULL,
  `tank` tinyint(1) NOT NULL DEFAULT 0,
  `keep_dry` tinyint(1) NOT NULL DEFAULT 0,
  `AHU_group` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `schedualed_by` varchar(512) DEFAULT NULL,
  `schedualed_at` datetime DEFAULT NULL,
  `version` tinyint(4) NOT NULL DEFAULT 1,
  `type_of_change` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `deparment_code` varchar(5) NOT NULL,
  `created_date` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_department` (`deparment_code`),
  KEY `idx_plan_master` (`plan_master_id`),
  KEY `idx_stage_code` (`stage_code`),
  KEY `idx_start` (`start`),
  KEY `idx_start_end` (`start`,`end`),
  KEY `idx_start_end_cleaning` (`start_clearning`,`end_clearning`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_plan_reroute_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_plan_reroute_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `run_code` varchar(36) NOT NULL,
  `source_stage_plan_id` int(10) unsigned NOT NULL,
  `source_title` varchar(512) DEFAULT NULL,
  `source_delta_minutes` int(11) NOT NULL,
  `stage_plan_id` int(10) unsigned NOT NULL,
  `old_start` datetime DEFAULT NULL,
  `old_end` datetime DEFAULT NULL,
  `old_start_clearning` datetime DEFAULT NULL,
  `old_end_clearning` datetime DEFAULT NULL,
  `new_start` datetime DEFAULT NULL,
  `new_end` datetime DEFAULT NULL,
  `new_start_clearning` datetime DEFAULT NULL,
  `new_end_clearning` datetime DEFAULT NULL,
  `shift_minutes` int(11) NOT NULL,
  `reason` varchar(512) DEFAULT NULL,
  `deparment_code` varchar(5) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `undone_at` datetime DEFAULT NULL,
  `undone_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reroute_run_code` (`run_code`),
  KEY `idx_reroute_stage_plan` (`stage_plan_id`),
  KEY `idx_reroute_source` (`source_stage_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stage_plan_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stage_plan_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_plan_id` bigint(20) unsigned NOT NULL,
  `returned_by` varchar(255) DEFAULT NULL,
  `returned_at` timestamp NULL DEFAULT NULL,
  `previous_actual_start` timestamp NULL DEFAULT NULL,
  `previous_actual_end` timestamp NULL DEFAULT NULL,
  `previous_actual_start_clearning` timestamp NULL DEFAULT NULL,
  `previous_actual_end_clearning` timestamp NULL DEFAULT NULL,
  `previous_yields` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stage_plan_returns_stage_plan_id_index` (`stage_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` smallint(5) unsigned NOT NULL,
  `name` varchar(50) NOT NULL,
  `create_by` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) NOT NULL,
  `name` varchar(20) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unit_code_unique` (`code`),
  UNIQUE KEY `unit_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unit_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unit_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint(20) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_management`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_management` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `userName` varchar(10) NOT NULL,
  `userGroup` varchar(255) NOT NULL,
  `passWord` varchar(255) NOT NULL,
  `fullName` varchar(255) NOT NULL,
  `deparment` varchar(50) NOT NULL,
  `groupName` varchar(50) NOT NULL,
  `mail` varchar(255) DEFAULT NULL,
  `isLocked` tinyint(1) NOT NULL DEFAULT 0,
  `failed_attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `locked_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `changePWdate` date NOT NULL,
  `hisPW_1` varchar(255) DEFAULT NULL,
  `hisPW_2` varchar(255) DEFAULT NULL,
  `hisPW_3` varchar(255) DEFAULT NULL,
  `prepareBy` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_activity` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_management_username_unique` (`userName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_permission` (
  `user_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `is_denied` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_role` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_table_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_table_preferences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `table_name` varchar(255) NOT NULL,
  `preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`preferences`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_table_preferences_user_id_table_name_unique` (`user_id`,`table_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usergroup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usergroup` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `prepareBy` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usergroup_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `validation_tracking`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `validation_tracking` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `MatID` varchar(50) NOT NULL,
  `MaterialName` varchar(255) NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `CC_num` varchar(20) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Chờ phê duyệt',
  `note` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `validation_tracking_intermediate_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `validation_tracking_intermediate_category` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `validation_tracking_id` bigint(20) unsigned NOT NULL,
  `intermediate_category_id` smallint(5) unsigned NOT NULL,
  `num_of_tracking_batch` tinyint(4) NOT NULL DEFAULT 1,
  `num_of_finished_batch` tinyint(4) NOT NULL DEFAULT 0,
  `note` text DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `fk_vt_ic_vt_id` (`validation_tracking_id`),
  CONSTRAINT `fk_vt_ic_vt_id` FOREIGN KEY (`validation_tracking_id`) REFERENCES `validation_tracking` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `validation_tracking_plan_master`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `validation_tracking_plan_master` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `validation_tracking_id` bigint(20) unsigned NOT NULL,
  `plan_master_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `fk_vt_pm_vt_id` (`validation_tracking_id`),
  CONSTRAINT `fk_vt_pm_vt_id` FOREIGN KEY (`validation_tracking_id`) REFERENCES `validation_tracking` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wip_coverage_snapshot_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wip_coverage_snapshot_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `snapshot_id` bigint(20) unsigned NOT NULL,
  `intermediate_code` varchar(50) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL COMMENT 'Đơn vị thật của mã này, ví dụ viên hoặc Kg',
  `stock_dvl` decimal(18,2) NOT NULL DEFAULT 0.00,
  `stock_lots` int(10) unsigned NOT NULL DEFAULT 0,
  `load_hours` decimal(12,1) DEFAULT NULL COMMENT 'Giờ máy mà riêng mã này đặt lên công đoạn tiêu thụ',
  `days_of_cover` decimal(8,2) DEFAULT NULL,
  `last_out_date` date DEFAULT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'ok',
  `batches` longtext DEFAULT NULL COMMENT 'JSON: [{plan_master_id, batch, stage_code, start, qty_dvl}]',
  PRIMARY KEY (`id`),
  KEY `idx_wip_detail_snapshot` (`snapshot_id`),
  CONSTRAINT `fk_wip_detail_snapshot` FOREIGN KEY (`snapshot_id`) REFERENCES `wip_coverage_snapshots` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wip_coverage_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wip_coverage_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `snapshot_date` date NOT NULL COMMENT 'Ngày chốt',
  `snapshot_at` datetime NOT NULL COMMENT 'Mốc thời gian tính tồn, thường là 06:00',
  `production_code` varchar(10) NOT NULL,
  `stage_group_code` varchar(4) NOT NULL COMMENT 'Nhóm công đoạn giữ tồn: PC, DH, BP',
  `next_stage_group_code` varchar(4) DEFAULT NULL COMMENT 'Nhóm tiêu thụ chính, chỉ để hiển thị nhãn',
  `stock_dvl` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Lượng tồn quy về đơn vị liều',
  `stock_lots` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Số lô đang nằm tồn',
  `orphan_lots` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Số lô không xác định được công đoạn kế tiếp',
  `load_hours` decimal(12,1) DEFAULT NULL COMMENT 'Giờ máy mà lượng tồn này đặt lên công đoạn tiêu thụ',
  `days_of_cover` decimal(8,2) DEFAULT NULL COMMENT 'Số ngày đáp ứng, rỗng nghĩa là không có nhu cầu',
  `first_shortage_date` date DEFAULT NULL COMMENT 'Ngày tồn cạn',
  `lowest_stock_dvl` decimal(18,2) DEFAULT NULL COMMENT 'Mức tồn thấp nhất trong khoảng dự báo',
  `lowest_stock_date` date DEFAULT NULL COMMENT 'Ngày tồn xuống thấp nhất',
  `top_product_days` decimal(8,2) DEFAULT NULL COMMENT 'Mã BTP cạn sớm nhất',
  `top_product_code` varchar(50) DEFAULT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'ok' COMMENT 'ok | warn | critical | no_demand',
  `horizon_days` smallint(5) unsigned NOT NULL DEFAULT 30,
  `capacity_basis` longtext DEFAULT NULL COMMENT 'JSON: [{stage_code, rooms, hours_per_day, share_per_day, lots_measured, window_days}]',
  `daily_series` longtext DEFAULT NULL COMMENT 'JSON: [{date, demand_dvl, supply_dvl, remaining_dvl}]',
  `supply_series` longtext DEFAULT NULL COMMENT 'JSON: [{date, output_kg, output_dvl, lots}] - sản lượng Pha chế từng ngày',
  `computed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_wip_snapshot` (`snapshot_date`,`production_code`,`stage_group_code`),
  KEY `idx_wip_snapshot_lookup` (`production_code`,`snapshot_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wip_coverage_thresholds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wip_coverage_thresholds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `production_code` varchar(10) NOT NULL COMMENT 'Mã phân xưởng: PXV1, PXV2...',
  `stage_group_code` varchar(4) NOT NULL COMMENT 'Nhóm công đoạn nguồn: PC, DH, BP',
  `critical_days` decimal(6,2) DEFAULT NULL COMMENT 'Dưới ngưỡng này là nguy cấp (ngày)',
  `warn_days` decimal(6,2) DEFAULT NULL COMMENT 'Dưới ngưỡng này là cảnh báo (ngày)',
  `horizon_days` smallint(5) unsigned NOT NULL DEFAULT 30 COMMENT 'Số ngày dự báo về phía trước',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_wip_threshold` (`production_code`,`stage_group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wip_stock_limits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wip_stock_limits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `production_code` varchar(10) NOT NULL COMMENT 'Mã phân xưởng: PXV1, PXV2...',
  `stage_group_code` varchar(4) NOT NULL COMMENT 'Công đoạn đang chờ: DH, BP, DG',
  `min_stock_dvl` decimal(18,2) DEFAULT NULL COMMENT 'Dưới mức này là thiếu hàng cho công đoạn sau (đơn vị liều)',
  `max_stock_dvl` decimal(18,2) DEFAULT NULL COMMENT 'Trên mức này là ứ hàng, công đoạn sau không tiêu thụ kịp (đơn vị liều)',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_wip_stock_limit` (`production_code`,`stage_group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `yield_policies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yield_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `production_code` varchar(10) NOT NULL COMMENT 'Mã phân xưởng: PXV1, PXV2...',
  `year` smallint(5) unsigned NOT NULL COMMENT 'Năm áp dụng',
  `month` tinyint(3) unsigned NOT NULL COMMENT 'Tháng áp dụng (1-12)',
  `target_month_dvl` double DEFAULT NULL COMMENT 'Target cả tháng (ĐVL)',
  `target_daily_dvl` double DEFAULT NULL COMMENT 'Target mỗi ngày (ĐVL)',
  `min_submit_pct` decimal(5,2) DEFAULT 100.00 COMMENT 'Ngưỡng % sản lượng lý thuyết tối thiểu để cho phép submit lịch (mặc định 100%)',
  `note` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_policy_month` (`production_code`,`year`,`month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `yield_policy_daily_overrides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yield_policy_daily_overrides` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `policy_id` bigint(20) unsigned NOT NULL,
  `target_date` date NOT NULL COMMENT 'Ngày cụ thể cần override',
  `target_qty_dvl` double DEFAULT NULL COMMENT 'Target ngày (ĐVL)',
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_daily_override` (`policy_id`,`target_date`),
  CONSTRAINT `yield_policy_daily_overrides_policy_id_foreign` FOREIGN KEY (`policy_id`) REFERENCES `yield_policies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `yields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `yields` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stage_plan_id` bigint(20) unsigned NOT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `yield` decimal(18,5) DEFAULT 0.00000,
  `created_by` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_date` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_yields_stage_plan` (`stage_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2025_07_01_112426_user',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2025_07_12_085846_productname_new_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2025_07_18_110613_create_testing_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2025_07_18_125829_create_group_and_instrument',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2025_07_21_133800_create_audit_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2025_07_23_112224_create_unit_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2025_07_24_110721_create_schedules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2025_07_27_123324_create_history_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2025_08_02_133231_create_room_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2025_08_02_140454_create_schdule_table[',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2025_08_03_093819_create_plan_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2025_08_03_120942_create_category_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2025_08_15_075846_create_source_material_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2025_08_16_110931_create_room_status_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2025_09_03_100952_create_dosage_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2025_09_03_131120_create_production_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2025_09_03_140520_create_stage_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2025_09_03_165338_create_market_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2025_09_04_075310_create_specification_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2025_09_09_084441_create_plan_master_history_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2025_09_10_105333_create_quota_history_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2025_09_13_155418_create_roles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2025_09_13_155504_create_permission_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2025_09_13_155530_create_user_role_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2025_09_13_155604_create_role_permission_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2025_09_14_142432_create_room_source_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2025_09_22_132925_create_stage_plan_history_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2025_09_23_123825_create_stage_plan_temp_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2026_08_13_100000_create_material_source_warning_market_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2026_08_13_110000_make_material_code_nullable_on_material_source_warning',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2026_08_13_120000_add_reminder_to_material_source_warning_room',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2026_08_14_090000_create_wip_coverage_tables',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2026_08_14_090100_add_code_indexes_to_stage_plan_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2026_08_14_090200_add_wip_coverage_permissions',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2026_08_14_100000_add_lowest_stock_to_wip_coverage_snapshots',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2026_08_14_110000_switch_wip_coverage_to_capacity_basis',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2026_08_20_090000_create_plan_master_infor_parkaging_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2026_08_20_090100_add_is_eu_to_market_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2026_08_20_090200_add_packaging_notification_permissions',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2026_09_14_100000_create_calibration_maintenance_assessment_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2026_09_14_150000_add_manual_fields_to_calibration_maintenance_assessment_table',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2026_09_14_160000_add_room_name_to_calibration_maintenance_assessment_table',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2026_09_14_170000_add_maintenance_assessment_permissions',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2026_09_26_080000_create_room_execution_log_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2026_09_26_080100_add_execution_indexes_to_stage_plan_and_yields',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2026_09_26_090000_create_schedule_reroute_settings_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2026_09_26_100000_add_dept_start_index_to_assignments',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2026_09_26_110000_add_from_execution_to_room_status',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2026_09_28_100000_add_check_to_room_execution_log',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2026_09_28_120000_create_room_execution_batch',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2026_10_01_090000_add_production_execution_permissions',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2026_10_05_090000_add_executor_role_and_production_record_permission',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2026_10_06_090000_remove_obsolete_execution_permissions',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2026_10_06_100000_add_execution_receive_release_permissions',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2026_10_06_110000_add_manual_lock_to_scheduling_locks',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2026_10_06_120000_add_manual_active_at_to_scheduling_locks',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2026_10_14_090000_create_employee_products_table',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2026_10_14_090100_create_assignment_activities_table',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2026_10_19_090000_create_login_histories_table',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2026_10_19_090100_add_login_history_permission',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2026_11_05_090000_add_forming_mold_support',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2026_11_06_090000_add_deparment_code_to_blister_mold',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2026_11_06_100000_remove_permissions_of_deleted_features',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2026_11_28_100000_add_excess_pro_return_lot_to_plan_master',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2026_12_08_100000_add_weigh_index_for_split_weighing',22);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2026_12_08_110000_add_split_names_for_pc_tht',23);
