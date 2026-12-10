-- Phòng ĐGTC + liên kết ĐGSC → ĐGTC (09/12/2026). Chạy sau 2026_12_08_split_packaging.sql.
-- Không đổi cấu trúc bảng: liên kết ghi vào room_links có sẵn (cùng bảng với liên kết Pha Chế → THT;
-- phân biệt theo công đoạn của phòng nguồn: 3 = PC→THT, 7 = ĐGSC→ĐGTC).
-- Chạy lại nhiều lần không sao (các câu đều có điều kiện).

-- 0) Công đoạn 10 = ĐGTC (đã có trong 2026_12_08, nhắc lại phòng khi chưa chạy file đó)
UPDATE stages SET name = 'ĐGSC', updated_at = NOW() WHERE code = 7;

INSERT INTO stages (code, name, create_by, created_at, updated_at)
SELECT 10, 'ĐGTC', 'System', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM stages WHERE code = 10);

-- 1) Khu ĐGTC đang khai là phòng Bảo Trì (stage_code 8, only_maintenance 1) → phòng sản xuất ĐGTC
--    (stage_code 10, only_maintenance 0: hiện trên Lịch Sản Xuất, phân công nhân sự như phòng sản xuất).
--    Lịch Bảo Trì đang có trên các khu (stage_plan.stage_code = 8) giữ nguyên.
--    Phòng ĐGSC (stage_code 7) giữ nguyên (room.stage vẫn 'ĐGSC-ĐGTC', vài màn hình còn so chuỗi này).
--      PXV1: SP1-KV1 … SP1-KV16 (18 khu)
--      PXDN: EP1-KV1 (mã 'EP1 - KV1'), EP1-KV2, EP1-KV3
--      PXV2: SP1 Đóng gói thứ cấp
--      PXVH: HP1 Secondary packing hall (dòng tổ ĐGSC-ĐGTC; dòng HP1 tổ AHU là khu bảo trì, giữ nguyên)
--      PXTN: không có khu ĐGTC riêng.

-- Xem trước
SELECT id, deparment_code, code, name, stage_code, stage, only_maintenance
FROM room
WHERE stage_code IN (8, 10) AND (
       (deparment_code = 'PXV1' AND code LIKE 'SP1-KV%')
    OR (deparment_code = 'PXDN' AND code IN ('EP1 - KV1', 'EP1-KV2', 'EP1-KV3') AND production_group = 'ĐGSC-ĐGTC')
    OR (deparment_code = 'PXV2' AND code = 'SP1' AND production_group = 'ĐGSC-ĐGTC')
    OR (deparment_code = 'PXVH' AND code = 'HP1' AND production_group = 'ĐGSC-ĐGTC')
);

UPDATE room
SET stage_code = 10, stage = 'ĐGTC', only_maintenance = 0, updated_at = NOW()
WHERE stage_code IN (8, 10) AND (
       (deparment_code = 'PXV1' AND code LIKE 'SP1-KV%')
    OR (deparment_code = 'PXDN' AND code IN ('EP1 - KV1', 'EP1-KV2', 'EP1-KV3') AND production_group = 'ĐGSC-ĐGTC')
    OR (deparment_code = 'PXV2' AND code = 'SP1' AND production_group = 'ĐGSC-ĐGTC')
    OR (deparment_code = 'PXVH' AND code = 'HP1' AND production_group = 'ĐGSC-ĐGTC')
);

-- 2) Liên kết ĐGSC → ĐGTC: PXV1 theo bảng phân khu (09/12/2026); PXV2, PXVH mỗi xưởng 1 phòng ĐGSC + 1 khu ĐGTC.
--    PXDN (E05, E09 → EP1-KV1..3) và PXTN chưa có phân khu: khai ở Dữ Liệu Gốc › Phòng Sản Xuất, nút 🔗 trên dòng phòng ĐGSC.
INSERT INTO room_links (source_room_id, target_room_id, active, created_at, updated_at)
SELECT s.id, t.id, 1, NOW(), NOW()
FROM (
    SELECT 'PXV1' AS dep, 'S48A' AS src, 'SP1-KV1' AS dst UNION ALL
    SELECT 'PXV1', 'S48B', 'SP1-KV2'  UNION ALL
    SELECT 'PXV1', 'S48C', 'SP1-KV3'  UNION ALL
    SELECT 'PXV1', 'S49', 'SP1-KV4'  UNION ALL
    SELECT 'PXV1', 'S50', 'SP1-KV5'  UNION ALL
    SELECT 'PXV1', 'S51', 'SP1-KV6A' UNION ALL
    SELECT 'PXV1', 'S94', 'SP1-KV6B' UNION ALL
    SELECT 'PXV1', 'S52', 'SP1-KV7'  UNION ALL
    SELECT 'PXV1', 'S53A', 'SP1-KV8A' UNION ALL
    SELECT 'PXV1', 'S53B', 'SP1-KV8B' UNION ALL
    SELECT 'PXV1', 'S54', 'SP1-KV9'  UNION ALL
    SELECT 'PXV1', 'S55', 'SP1-KV10' UNION ALL
    SELECT 'PXV1', 'S80', 'SP1-KV11' UNION ALL
    SELECT 'PXV1', 'S81', 'SP1-KV12' UNION ALL
    SELECT 'PXV1', 'S82', 'SP1-KV13' UNION ALL
    SELECT 'PXV1', 'S83', 'SP1-KV14' UNION ALL
    SELECT 'PXV1', 'S84', 'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S85', 'SP1-KV16' UNION ALL
    SELECT 'PXV1', 'S64', 'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S64', 'SP1-KV16' UNION ALL
    SELECT 'PXV1', 'S63', 'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S63', 'SP1-KV16' UNION ALL
    SELECT 'PXV1', 'S65', 'SP1-KV15' UNION ALL
    SELECT 'PXV1', 'S65', 'SP1-KV16' UNION ALL
    SELECT 'PXV2', 'S13', 'SP1'      UNION ALL
    SELECT 'PXVH', 'H10', 'HP1'
) m
JOIN room s ON s.code = m.src AND s.deparment_code = m.dep AND s.stage_code = 7
JOIN room t ON t.code = m.dst AND t.deparment_code = m.dep AND t.stage_code = 10
WHERE NOT EXISTS (
    SELECT 1 FROM room_links l WHERE l.source_room_id = s.id AND l.target_room_id = t.id
);

-- Kiểm tra
SELECT s.deparment_code, s.code AS dgsc, s.name, t.code AS dgtc, t.name, l.active
FROM room_links l
JOIN room s ON s.id = l.source_room_id
JOIN room t ON t.id = l.target_room_id
WHERE s.stage_code = 7
ORDER BY s.deparment_code, s.order_by, t.order_by;
