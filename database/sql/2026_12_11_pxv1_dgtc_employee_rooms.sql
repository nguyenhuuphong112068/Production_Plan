-- PXV1: bổ sung phòng ĐGTC cho nhân viên tổ ĐGTC (11/12/2026)
-- Từ 10/12/2026 Lịch Công Tác tách tổ: tổ ĐGTC (group_id = 8) chỉ thấy khu ĐGTC (room.stage_code = 10).
-- Nhân viên tổ ĐGTC đang được khai phòng ĐGSC (line ép vỉ, stage_code = 7) → thêm khu ĐGTC tương ứng
-- theo liên kết phòng ĐGSC → ĐGTC (room_links, nút 🔗 ở Phòng Sản Xuất), ví dụ S48A → SP1-KV1.
--
-- Chỉ cho tổ ĐGTC (group_id = 8) của PXV1, không đụng tổ ĐGSC (group_id = 7):
--   Bước 1 thêm khu ĐGTC; Bước 2 xoá phòng ĐGSC (EV, stage_code = 7) khỏi định mức tổ ĐGTC.
--   Chạy ĐÚNG THỨ TỰ: bước 1 đọc phòng ĐGSC để suy ra khu ĐGTC.
--   - Bậc (level)           = bậc cao nhất trong các line dẫn về khu đó
--   - Ưu tiên (priority_level) = ưu tiên cao nhất (số nhỏ nhất) trong các line đó
--   - active                = 1 nếu có ít nhất một line đang bật
-- Chạy lại nhiều lần không sao (bỏ qua dòng nhân viên – tổ – khu đã có).

-- Xem trước: số dòng sẽ thêm
SELECT COUNT(*) AS so_dong_se_them, COUNT(DISTINCT x.employees_id) AS so_nhan_vien
FROM (
    SELECT ea.employees_id, t.id AS room_id
    FROM employee_assignments ea
    JOIN room s ON s.id = ea.room_id AND s.stage_code = 7 AND s.deparment_code = 'PXV1'
    JOIN room_links l ON l.source_room_id = s.id AND l.active = 1
    JOIN room t ON t.id = l.target_room_id AND t.stage_code = 10 AND t.deparment_code = 'PXV1'
    WHERE ea.production_code = 'PXV1' AND ea.group_id = 8 AND ea.room_id > 0
      AND NOT EXISTS (
          SELECT 1 FROM employee_assignments e2
          WHERE e2.employees_id = ea.employees_id AND e2.production_code = 'PXV1'
            AND e2.group_id = 8 AND e2.room_id = t.id
      )
    GROUP BY ea.employees_id, t.id
) x;

-- Thêm
INSERT INTO employee_assignments
    (employees_id, production_code, is_main, group_id, room_id, level, active, priority_level, created_by, created_at, updated_at)
SELECT ea.employees_id, 'PXV1', MAX(ea.is_main), 8, t.id,
       MAX(ea.level), MAX(ea.active), MIN(COALESCE(ea.priority_level, 1)),
       'Auto-generate (ĐGSC→ĐGTC)', NOW(), NOW()
FROM employee_assignments ea
JOIN room s ON s.id = ea.room_id AND s.stage_code = 7 AND s.deparment_code = 'PXV1'
JOIN room_links l ON l.source_room_id = s.id AND l.active = 1
JOIN room t ON t.id = l.target_room_id AND t.stage_code = 10 AND t.deparment_code = 'PXV1'
WHERE ea.production_code = 'PXV1' AND ea.group_id = 8 AND ea.room_id > 0
  AND NOT EXISTS (
      SELECT 1 FROM employee_assignments e2
      WHERE e2.employees_id = ea.employees_id AND e2.production_code = 'PXV1'
        AND e2.group_id = 8 AND e2.room_id = t.id
  )
GROUP BY ea.employees_id, t.id;

-- Bước 2: bỏ phòng ĐGSC (EV) khỏi định mức nhân viên tổ ĐGTC.
--   Chỉ xoá khi nhân viên đó đã có ít nhất một khu ĐGTC (để không mất tư cách thành viên tổ).
DELETE ea FROM employee_assignments ea
JOIN room s ON s.id = ea.room_id AND s.stage_code = 7 AND s.deparment_code = 'PXV1'
WHERE ea.production_code = 'PXV1' AND ea.group_id = 8
  AND EXISTS (
      SELECT 1 FROM (
          SELECT DISTINCT e2.employees_id
          FROM employee_assignments e2
          JOIN room t ON t.id = e2.room_id AND t.stage_code = 10
          WHERE e2.production_code = 'PXV1' AND e2.group_id = 8
      ) has_dgtc
      WHERE has_dgtc.employees_id = ea.employees_id
  );

-- Kiểm tra: còn phòng ĐGSC nào trong tổ ĐGTC không (mong đợi 0 dòng)
SELECT COUNT(*) AS con_phong_dgsc
FROM employee_assignments ea
JOIN room s ON s.id = ea.room_id AND s.stage_code = 7
WHERE ea.production_code = 'PXV1' AND ea.group_id = 8;

-- Kiểm tra: số dòng khu ĐGTC của tổ ĐGTC sau khi thêm
SELECT t.code, COUNT(*) AS so_nhan_vien, SUM(ea.active) AS dang_bat
FROM employee_assignments ea
JOIN room t ON t.id = ea.room_id AND t.stage_code = 10
WHERE ea.production_code = 'PXV1' AND ea.group_id = 8
GROUP BY t.code
ORDER BY t.code;
