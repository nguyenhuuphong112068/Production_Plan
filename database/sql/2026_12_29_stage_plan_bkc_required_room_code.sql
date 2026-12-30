-- =====================================================================================
-- 29/12/2026 - Bảng sao lưu và bảng lịch sử lịch: nới cột cho bằng bảng lịch (stage_plan)
--
-- 1. stage_plan_bkc.required_room_code (phòng chỉ định): 20 → 50 ký tự. Lịch có danh sách phòng dài hơn 20 ký tự
--    (vd lịch bảo trì PXTN "LG1+A7.1+LA5,6+L19_L21+L2,3") làm cả lượt sao lưu báo lỗi 1406 "Data too long",
--    Kiểm soát tồn BTP của phân xưởng đó cũng dừng theo.
-- 2. stage_plan_bkc.campaign_code và stage_plan_history.campaign_code (mã chiến dịch): 20 → 100 ký tự. Mã bảo trì
--    dài nhất hiện nay (vd "MAGS/PDS238/04_1226") đã gần chạm 20 ký tự.
--
-- Chỉ nới rộng cột, không đổi dữ liệu. Chạy trước hay sau khi đưa code lên đều được, chạy lại nhiều lần không sao.
-- Trên máy local (236.000 dòng lịch sử) chạy dưới 1 giây; trong lúc chạy thao tác ghi lịch phải chờ, nên chọn lúc ít người dùng.
-- Chọn đúng CSDL trước khi chạy (phpMyAdmin: bấm tên CSDL bên trái).
-- =====================================================================================

ALTER TABLE `stage_plan_bkc`
    MODIFY COLUMN `required_room_code` VARCHAR(50) NULL DEFAULT NULL,
    MODIFY COLUMN `campaign_code` VARCHAR(100) NULL DEFAULT NULL;

ALTER TABLE `stage_plan_history`
    MODIFY COLUMN `campaign_code` VARCHAR(100) NULL DEFAULT NULL;

-- Kiểm tra: phải thấy varchar(50), varchar(100), varchar(100)
SHOW COLUMNS FROM `stage_plan_bkc` LIKE 'required_room_code';
SHOW COLUMNS FROM `stage_plan_bkc` LIKE 'campaign_code';
SHOW COLUMNS FROM `stage_plan_history` LIKE 'campaign_code';
