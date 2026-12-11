-- Khu ĐGTC Nhận / Trả phòng THEO ĐGSC (10/12/2026): khu ĐGTC chưa có tablet nên khi tổ ĐGSC (phòng Online, có liên kết
-- sang khu này) Nhận phòng / Trả phòng / Đổi sản phẩm / Hoàn tác, lô ĐGTC tương ứng ở khu này được ghi cùng giờ.
--   room.receive_with_primary = 1: khu ĐGTC đi theo ĐGSC, không tự Nhận / Trả phòng lô sản xuất (vẫn tự nhận BT / sự kiện).
--   room.receive_with_primary = 0: khu tự Nhận / Trả phòng riêng (khi đã có tablet).
-- Chỉ có nghĩa với khu ĐGTC (stage_code 10). Mặc định: BẬT cho các khu ĐGTC của PXV1, phân xưởng khác tắt.
-- Bật / tắt bằng 1 công tắc chung cho cả phân xưởng (chỉ Admin thấy) ở trang Thực Thi Sản Xuất. Chạy sau 2026_12_10_room_secondary_online.sql.
-- Chạy lại nhiều lần không sao (chỉ bật PXV1 lúc thêm cột lần đầu).

SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'room' AND COLUMN_NAME = 'receive_with_primary'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE room ADD COLUMN receive_with_primary TINYINT(1) NOT NULL DEFAULT 0 AFTER secondary_online',
    'SELECT ''room.receive_with_primary đã có'' AS note');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(@col_exists = 0,
    'UPDATE room SET receive_with_primary = 1 WHERE stage_code = 10 AND deparment_code = ''PXV1''',
    'SELECT ''giữ nguyên khai báo hiện có'' AS note');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Kiểm tra
SELECT deparment_code, code, name, receive_with_primary
FROM room
WHERE stage_code = 10 AND active = 1
ORDER BY deparment_code, order_by, code;
