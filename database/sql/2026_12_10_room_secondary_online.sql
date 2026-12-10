-- Hình thức chuyển ĐGSC → ĐGTC của phòng ĐGSC (10/12/2026). Chạy sau 2026_12_09_dgtc_rooms_and_links.sql.
--   room.secondary_online = 1: Online  - ĐGTC chạy SONG SONG với ĐGSC (ĐGTC bắt đầu cùng lúc ĐGSC, ở khu ĐGTC liên kết).
--   room.secondary_online = 0: Offline - ĐGSC chạy xong mới chuyển ra khu ĐGTC đóng (ĐGTC bắt đầu sau khi ĐGSC kết thúc).
-- Chỉ có nghĩa với phòng ĐGSC (stage_code 7). Mặc định Online; chỉnh từng phòng ở Dữ Liệu Gốc > Phòng Sản Xuất (nút 🔗).
-- Chạy lại nhiều lần không sao.

SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'room' AND COLUMN_NAME = 'secondary_online'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE room ADD COLUMN secondary_online TINYINT(1) NOT NULL DEFAULT 1 AFTER max_parallel',
    'SELECT ''room.secondary_online đã có'' AS note');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Kiểm tra
SELECT deparment_code, code, name, secondary_online
FROM room
WHERE stage_code = 7 AND active = 1
ORDER BY deparment_code, order_by, code;
