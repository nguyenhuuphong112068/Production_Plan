-- Đồng bộ ĐỊNH MỨC ĐGTC (quota.stage_code 10) theo ĐỊNH MỨC ĐGSC (stage_code 7) ở phòng ONLINE (15/12/2026).
-- Quy tắc (user 14–15/12/2026), giống phần mềm (SecondaryPackagingQuotaService::syncOnlineFromPrimary):
--   * Chỉ phòng ĐGSC khai Online (room.secondary_online = 1) ảnh hưởng ĐGTC; phòng Offline không đụng tới.
--   * Khu ĐGTC = khu liên kết với phòng ĐGSC (room_links đang hiệu lực, nút 🔗 ở Phòng Sản Xuất).
--   * Nguồn = định mức ĐGSC đang hiệu lực (active = 1) cùng BTP + TP. Một khu nhận từ nhiều phòng Online cùng mã
--     → lấy định mức ĐGSC sửa sau cùng (updated_at, không có thì created_at; trùng giờ lấy id lớn hơn).
--   * Cột chép: p_time, m_time, C1_time, C2_time, maxofbatch_campaign, campaign_index, keep_dry.
--     KHÔNG đổi: ghi chú, phân xưởng, trạng thái hiệu lực của dòng ĐGTC.
--   * Dòng ĐGTC bị đổi → bản cũ ghi vào quota_history (nút Lịch sử ở trang Định mức).
--   * Khu chưa có định mức ĐGTC cho mã đó → tạo mới (process_code = BTP_TP_khu).
-- Chạy lại nhiều lần không sinh trùng (lần sau: 0 dòng lệch, 0 dòng thiếu).
--
-- CHẠY SAU: 2026_12_09_dgtc_rooms_and_links.sql và 2026_12_10_room_secondary_online.sql (cột room.secondary_online).
-- Chạy trên TỪNG CSDL (vd pms và pms_iqoqoq). Chỉ muốn kiểm tra: chạy PHẦN 1 + PHẦN 2 (không ghi gì).

-- ===================================================================== PHẦN 1) NGUỒN ĐGSC ONLINE
DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_src;
CREATE TEMPORARY TABLE tmp_dgtc_src AS
SELECT p.id AS src_id, s.code AS src_room, p.intermediate_code, p.finished_product_code,
       t.id AS target_room_id, t.code AS target_room, t.deparment_code AS target_dep,
       p.p_time, p.m_time, p.C1_time, p.C2_time, p.maxofbatch_campaign, p.campaign_index, p.keep_dry,
       p.tank, p.is_surplus_recovery, p.deparment_code AS src_dep,
       CONCAT(DATE_FORMAT(COALESCE(p.updated_at, p.created_at, '2000-01-01'), '%Y%m%d%H%i%s'), LPAD(p.id, 12, '0')) AS pick_key
FROM quota p
JOIN room s ON s.id = p.room_id AND s.stage_code = 7 AND s.secondary_online = 1
JOIN room_links l ON l.source_room_id = s.id AND l.active = 1
JOIN room t ON t.id = l.target_room_id AND t.stage_code = 10 AND t.active = 1
WHERE p.stage_code = 7 AND p.active = 1;

-- Mỗi (BTP, TP, khu) giữ 1 nguồn: định mức ĐGSC sửa sau cùng
DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_pick_key;
CREATE TEMPORARY TABLE tmp_dgtc_pick_key AS
SELECT intermediate_code, finished_product_code, target_room_id, MAX(pick_key) AS pick_key, COUNT(*) AS so_nguon
FROM tmp_dgtc_src
GROUP BY intermediate_code, finished_product_code, target_room_id;

DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_pick;
CREATE TEMPORARY TABLE tmp_dgtc_pick AS
SELECT s.*, k.so_nguon
FROM tmp_dgtc_src s
JOIN tmp_dgtc_pick_key k ON k.intermediate_code = s.intermediate_code
                        AND k.finished_product_code = s.finished_product_code
                        AND k.target_room_id = s.target_room_id
                        AND k.pick_key = s.pick_key;

-- ===================================================================== PHẦN 2) KIỂM TRA (chỉ đọc)
-- 2a) Tổng hợp theo phân xưởng: số cặp Online, số dòng ĐGTC lệch (sẽ cập nhật), số cặp chưa có ĐGTC (sẽ tạo)
SELECT k.target_dep AS phan_xuong,
       COUNT(*) AS so_cap_online,
       SUM(k.so_nguon > 1) AS khu_nhieu_nguon,
       SUM(EXISTS (SELECT 1 FROM quota q
                   WHERE q.stage_code = 10 AND q.intermediate_code = k.intermediate_code
                     AND q.finished_product_code = k.finished_product_code AND q.room_id = k.target_room_id
                     AND NOT (q.p_time <=> k.p_time AND q.m_time <=> k.m_time AND q.C1_time <=> k.C1_time
                              AND q.C2_time <=> k.C2_time AND q.maxofbatch_campaign <=> k.maxofbatch_campaign
                              AND q.campaign_index <=> k.campaign_index AND q.keep_dry <=> k.keep_dry))) AS se_cap_nhat,
       SUM(NOT EXISTS (SELECT 1 FROM quota q
                       WHERE q.stage_code = 10 AND q.intermediate_code = k.intermediate_code
                         AND q.finished_product_code = k.finished_product_code AND q.room_id = k.target_room_id)) AS se_tao_moi
FROM tmp_dgtc_pick k
GROUP BY k.target_dep;

-- 2b) Chi tiết dòng ĐGTC lệch: giá trị hiện tại → giá trị theo ĐGSC
SELECT q.id AS quota_dgtc_id, q.deparment_code, k.target_room AS khu, k.src_room AS theo_phong_dgsc, k.src_id AS quota_dgsc_id,
       q.intermediate_code, q.finished_product_code, q.active,
       CONCAT_WS(' | ', q.p_time, q.m_time, q.C1_time, q.C2_time, q.maxofbatch_campaign, q.campaign_index, q.keep_dry) AS dgtc_hien_tai,
       CONCAT_WS(' | ', k.p_time, k.m_time, k.C1_time, k.C2_time, k.maxofbatch_campaign, k.campaign_index, k.keep_dry) AS theo_dgsc
FROM quota q
JOIN tmp_dgtc_pick k ON k.intermediate_code = q.intermediate_code
                    AND k.finished_product_code = q.finished_product_code
                    AND k.target_room_id = q.room_id
WHERE q.stage_code = 10
  AND NOT (q.p_time <=> k.p_time AND q.m_time <=> k.m_time AND q.C1_time <=> k.C1_time
           AND q.C2_time <=> k.C2_time AND q.maxofbatch_campaign <=> k.maxofbatch_campaign
           AND q.campaign_index <=> k.campaign_index AND q.keep_dry <=> k.keep_dry)
ORDER BY q.deparment_code, k.target_room, q.finished_product_code;

-- ===================================================================== PHẦN 3) CẬP NHẬT + TẠO MỚI
START TRANSACTION;

-- 3a) Lưu bản cũ của dòng sắp đổi vào lịch sử định mức
INSERT INTO quota_history (quota_id, process_code, intermediate_code, finished_product_code, room_id,
                           p_time, m_time, C1_time, C2_time, stage_code, maxofbatch_campaign, note,
                           deparment_code, active, prepared_by, created_at, updated_at)
SELECT q.id, CONCAT(LEFT(q.process_code, 30), '_', UNIX_TIMESTAMP(), '_', q.id), q.intermediate_code, q.finished_product_code, q.room_id,
       q.p_time, q.m_time, q.C1_time, q.C2_time, q.stage_code, q.maxofbatch_campaign, COALESCE(q.note, ''),
       q.deparment_code, q.active, 'SQL đồng bộ ĐGTC theo ĐGSC Online', NOW(), NOW()
FROM quota q
JOIN tmp_dgtc_pick k ON k.intermediate_code = q.intermediate_code
                    AND k.finished_product_code = q.finished_product_code
                    AND k.target_room_id = q.room_id
WHERE q.stage_code = 10
  AND NOT (q.p_time <=> k.p_time AND q.m_time <=> k.m_time AND q.C1_time <=> k.C1_time
           AND q.C2_time <=> k.C2_time AND q.maxofbatch_campaign <=> k.maxofbatch_campaign
           AND q.campaign_index <=> k.campaign_index AND q.keep_dry <=> k.keep_dry);

-- 3b) Cập nhật dòng ĐGTC lệch theo ĐGSC Online
UPDATE quota q
JOIN tmp_dgtc_pick k ON k.intermediate_code = q.intermediate_code
                    AND k.finished_product_code = q.finished_product_code
                    AND k.target_room_id = q.room_id
SET q.p_time = k.p_time, q.m_time = k.m_time, q.C1_time = k.C1_time, q.C2_time = k.C2_time,
    q.maxofbatch_campaign = k.maxofbatch_campaign, q.campaign_index = k.campaign_index, q.keep_dry = k.keep_dry,
    q.prepared_by = 'SQL đồng bộ ĐGTC theo ĐGSC Online', q.updated_at = NOW()
WHERE q.stage_code = 10
  AND NOT (q.p_time <=> k.p_time AND q.m_time <=> k.m_time AND q.C1_time <=> k.C1_time
           AND q.C2_time <=> k.C2_time AND q.maxofbatch_campaign <=> k.maxofbatch_campaign
           AND q.campaign_index <=> k.campaign_index AND q.keep_dry <=> k.keep_dry);

-- 3c) Tạo định mức ĐGTC còn thiếu (bỏ qua nếu process_code đã có ở dòng khác)
INSERT INTO quota (process_code, intermediate_code, finished_product_code, room_id, p_time, m_time, C1_time, C2_time,
                   campaign_index, stage_code, weigh_index, maxofbatch_campaign, note, deparment_code, tank,
                   is_surplus_recovery, keep_dry, active, prepared_by, created_at, updated_at)
SELECT CONCAT(k.intermediate_code, '_', k.finished_product_code, '_', k.target_room_id),
       k.intermediate_code, k.finished_product_code, k.target_room_id, k.p_time, k.m_time, k.C1_time, k.C2_time,
       k.campaign_index, 10, 1, k.maxofbatch_campaign, LEFT(CONCAT('Theo ĐGSC Online quota #', k.src_id), 255),
       COALESCE(NULLIF(k.target_dep, ''), k.src_dep), k.tank, k.is_surplus_recovery, k.keep_dry, 1,
       'SQL đồng bộ ĐGTC theo ĐGSC Online', NOW(), NOW()
FROM tmp_dgtc_pick k
WHERE NOT EXISTS (SELECT 1 FROM quota q
                  WHERE q.stage_code = 10 AND q.intermediate_code = k.intermediate_code
                    AND q.finished_product_code = k.finished_product_code AND q.room_id = k.target_room_id)
  AND NOT EXISTS (SELECT 1 FROM quota q
                  WHERE q.process_code = CONCAT(k.intermediate_code, '_', k.finished_product_code, '_', k.target_room_id));

COMMIT;

-- ===================================================================== PHẦN 4) KIỂM TRA LẠI (mong đợi se_cap_nhat = 0, se_tao_moi = 0)
SELECT k.target_dep AS phan_xuong,
       COUNT(*) AS so_cap_online,
       SUM(EXISTS (SELECT 1 FROM quota q
                   WHERE q.stage_code = 10 AND q.intermediate_code = k.intermediate_code
                     AND q.finished_product_code = k.finished_product_code AND q.room_id = k.target_room_id
                     AND NOT (q.p_time <=> k.p_time AND q.m_time <=> k.m_time AND q.C1_time <=> k.C1_time
                              AND q.C2_time <=> k.C2_time AND q.maxofbatch_campaign <=> k.maxofbatch_campaign
                              AND q.campaign_index <=> k.campaign_index AND q.keep_dry <=> k.keep_dry))) AS se_cap_nhat,
       SUM(NOT EXISTS (SELECT 1 FROM quota q
                       WHERE q.stage_code = 10 AND q.intermediate_code = k.intermediate_code
                         AND q.finished_product_code = k.finished_product_code AND q.room_id = k.target_room_id)) AS se_tao_moi
FROM tmp_dgtc_pick k
GROUP BY k.target_dep;

DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_pick;
DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_pick_key;
DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_src;
