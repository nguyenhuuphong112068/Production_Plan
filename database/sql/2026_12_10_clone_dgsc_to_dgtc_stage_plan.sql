-- Nhân bản lịch ĐGSC (stage_code 7) thành ĐGTC (stage_code 10) cho dữ liệu cũ (10/12/2026).
-- Trước khi tách Đóng gói, dòng _7 là "ĐGSC-ĐGTC" gộp. Mỗi dòng _7 (TOÀN BỘ, không xét danh mục TP) sinh thêm 1 dòng _10:
--   * giữ nguyên giờ lý thuyết (start/end, vệ sinh), giờ thực tế (actual_*), trạng thái (finished, active,
--     submit, schedualed, received...), sản lượng, người/ngày xác nhận... – chép y hệt dòng _7;
--   * NGOẠI LỆ – dòng _7 đã sắp trên phòng ĐGSC Offline (room.secondary_online = 0: ĐGSC xong mới chuyển ra
--     khu ĐGTC): KHÔNG chép giờ lý thuyết → start, end, start_clearning, end_clearning, title_clearning = NULL.
--     Dòng chưa Nhận phòng (actual_start NULL, finished = 0) về danh sách chờ như "Xoá lịch": resourceId = NULL,
--     schedualed = 0, submit = 0, accept_quarantine = 0 – để sắp lịch lại cho ĐGTC sau khi ĐGSC kết thúc.
--     Dòng đã Nhận phòng / đã hoàn thành vẫn chép phòng, giờ thực tế, trạng thái như trên;
--   * code = {..}_10, predecessor_code = code dòng _7, nextcessor_code = NULL, order_by = 7 (như Gửi kế hoạch);
--   * dòng _7 được nối sang: nextcessor_code = code dòng _10 (quy tắc hiện hành: CĐ trước → _7 → _10);
--   * phòng (resourceId): khu ĐGTC liên kết với phòng ĐGSC (room_links, nút 🔗 ở Phòng Sản Xuất);
--     phòng liên kết nhiều khu → khu có id nhỏ nhất; phòng chưa liên kết → giữ phòng ĐGSC (xem mục 0b);
--   * required_room_code = NULL (yêu cầu phòng của ĐGSC không áp cho ĐGTC).
-- Lô đã có dòng _10 thì bỏ qua → chạy lại nhiều lần không sinh trùng.
--
-- CHẠY SAU: 2026_12_08_split_packaging.sql, 2026_12_09_dgtc_rooms_and_links.sql (khu ĐGTC stage 10 + liên kết
-- phòng) và 2026_12_10_room_secondary_online.sql (khai Online/Offline cho phòng ĐGSC – khai xong mới chạy file này).
-- Nên sao lưu bảng stage_plan trước khi chạy.

-- ===================================================================== 0) XEM TRƯỚC
-- 0a) Số dòng sẽ nhân bản, theo trạng thái (phong_offline = 1: không chép giờ lý thuyết)
SELECT (r.secondary_online = 0) AS phong_offline, s.finished, s.active, (s.start IS NOT NULL) AS co_lich,
       (s.actual_start IS NOT NULL) AS da_nhan_phong, COUNT(*) AS so_dong
FROM stage_plan s
LEFT JOIN room r ON r.id = s.resourceId
WHERE s.stage_code = 7
  AND s.code LIKE '%\_7'
  AND NOT EXISTS (SELECT 1 FROM stage_plan t WHERE t.plan_master_id = s.plan_master_id AND t.stage_code = 10)
GROUP BY phong_offline, s.finished, s.active, co_lich, da_nhan_phong;

-- 0b) Phòng ĐGSC → khu ĐGTC sẽ dùng (khu_dgtc NULL = chưa liên kết, dòng _10 giữ phòng ĐGSC)
SELECT r.deparment_code, r.code AS phong_dgsc,
       CASE WHEN r.secondary_online = 0 THEN 'Offline' ELSE 'Online' END AS hinh_thuc, MIN(t.id) AS khu_dgtc_id,
       GROUP_CONCAT(DISTINCT t.code ORDER BY t.id) AS cac_khu_lien_ket, COUNT(DISTINCT s.id) AS so_dong
FROM stage_plan s
JOIN room r ON r.id = s.resourceId
LEFT JOIN room_links l ON l.source_room_id = r.id AND l.active = 1
LEFT JOIN room t ON t.id = l.target_room_id AND t.stage_code = 10
WHERE s.stage_code = 7
GROUP BY r.id, r.deparment_code, r.code, r.secondary_online
ORDER BY r.deparment_code, r.code;

-- ===================================================================== 1) NHÂN BẢN
START TRANSACTION;

DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_room;
CREATE TEMPORARY TABLE tmp_dgtc_room (
  source_room_id BIGINT UNSIGNED PRIMARY KEY,
  target_room_id BIGINT UNSIGNED NOT NULL
);
INSERT INTO tmp_dgtc_room (source_room_id, target_room_id)
SELECT l.source_room_id, MIN(l.target_room_id)
FROM room_links l
JOIN room src ON src.id = l.source_room_id AND src.stage_code = 7
JOIN room t   ON t.id   = l.target_room_id AND t.stage_code = 10
WHERE l.active = 1
GROUP BY l.source_room_id;

INSERT INTO stage_plan (
  plan_list_id, plan_master_id, product_caterogy_id, blister_mold_id, predecessor_code, code, nextcessor_code,
  campaign_code, order_by, order_by_line, clearning_validation, schedualed, not_schedule, finished, active,
  stage_code, weigh_index, weigh_name, title, first_in_campaign, start, end, resourceId, accept_quarantine,
  required_room_code, title_clearning, start_clearning, end_clearning, scheduling_direction, tank, keep_dry,
  immediately, submit, AHU_group, quarantine_time, schedualed_by, schedualed_at, actual_start, actual_end,
  actual_start_clearning, actual_end_clearning, note, yields, yields_batch_qty, number_of_boxes,
  Theoretical_yields, Theoretical_yields_qty, quarantine_room_code, deparment_code, weighed, selected,
  created_date, created_by, finished_date, finished_by, quarantined_by, quarantined_date,
  receive_packaging_date, received, receive_second_packaging_date, received_second_packaging,
  packaging_confirm_by, packaging_confirm_date, second_packaging_confirm_by, second_packaging_confirm_date,
  overlap, comfirm_of_lead, comfirm_of_lead_by, comfirm_of_lead_at
)
SELECT
  s.plan_list_id, s.plan_master_id, s.product_caterogy_id, s.blister_mold_id,
  s.code,                                                   -- predecessor = dòng _7
  CONCAT(LEFT(s.code, CHAR_LENGTH(s.code) - 2), '_10'),     -- {..}_7 → {..}_10
  NULL,                                                     -- ĐGTC là CĐ cuối
  s.campaign_code, 7, s.order_by_line, s.clearning_validation,
  CASE WHEN (r.secondary_online <=> 0 AND s.actual_start IS NULL AND s.finished = 0) THEN 0 ELSE s.schedualed END,             -- schedualed
  s.not_schedule, s.finished, s.active,
  10, s.weigh_index, s.weigh_name, s.title, s.first_in_campaign,
  CASE WHEN r.secondary_online <=> 0 THEN NULL ELSE s.start END,           -- Offline: không chép giờ lý thuyết
  CASE WHEN r.secondary_online <=> 0 THEN NULL ELSE s.end END,
  CASE WHEN s.resourceId IS NULL OR (r.secondary_online <=> 0 AND s.actual_start IS NULL AND s.finished = 0) THEN NULL ELSE COALESCE(m.target_room_id, s.resourceId) END,
  CASE WHEN (r.secondary_online <=> 0 AND s.actual_start IS NULL AND s.finished = 0) THEN 0 ELSE s.accept_quarantine END,
  NULL,                                                     -- required_room_code
  CASE WHEN r.secondary_online <=> 0 THEN NULL ELSE s.title_clearning END,
  CASE WHEN r.secondary_online <=> 0 THEN NULL ELSE s.start_clearning END,
  CASE WHEN r.secondary_online <=> 0 THEN NULL ELSE s.end_clearning END,
  s.scheduling_direction, s.tank, s.keep_dry,
  s.immediately,
  CASE WHEN (r.secondary_online <=> 0 AND s.actual_start IS NULL AND s.finished = 0) THEN 0 ELSE s.submit END,                 -- submit
  s.AHU_group, s.quarantine_time, s.schedualed_by, s.schedualed_at, s.actual_start, s.actual_end,
  s.actual_start_clearning, s.actual_end_clearning, s.note, s.yields, s.yields_batch_qty, s.number_of_boxes,
  s.Theoretical_yields, s.Theoretical_yields_qty, s.quarantine_room_code, s.deparment_code, s.weighed, s.selected,
  s.created_date, s.created_by, s.finished_date, s.finished_by, s.quarantined_by, s.quarantined_date,
  s.receive_packaging_date, s.received, s.receive_second_packaging_date, s.received_second_packaging,
  s.packaging_confirm_by, s.packaging_confirm_date, s.second_packaging_confirm_by, s.second_packaging_confirm_date,
  s.overlap, s.comfirm_of_lead, s.comfirm_of_lead_by, s.comfirm_of_lead_at
FROM stage_plan s
LEFT JOIN tmp_dgtc_room m ON m.source_room_id = s.resourceId
LEFT JOIN room r ON r.id = s.resourceId
WHERE s.stage_code = 7
  AND s.code LIKE '%\_7'
  AND NOT EXISTS (SELECT 1 FROM stage_plan t WHERE t.plan_master_id = s.plan_master_id AND t.stage_code = 10);

-- Nối _7 → _10 (chỉ dòng _7 chưa trỏ đi đâu)
UPDATE stage_plan s
JOIN stage_plan t ON t.plan_master_id = s.plan_master_id AND t.stage_code = 10 AND t.predecessor_code = s.code
SET s.nextcessor_code = t.code
WHERE s.stage_code = 7
  AND (s.nextcessor_code IS NULL OR s.nextcessor_code = '');

DROP TEMPORARY TABLE IF EXISTS tmp_dgtc_room;

-- Kiểm tra trước khi COMMIT (mong đợi 0 và 0):
--   con_thieu_dong_10: dòng _7 chưa có _10;  offline_con_gio_ly_thuyet: dòng _10 của phòng ĐGSC Offline vẫn có start
SELECT
  (SELECT COUNT(*) FROM stage_plan s
    WHERE s.stage_code = 7 AND s.code LIKE '%\_7'
      AND NOT EXISTS (SELECT 1 FROM stage_plan t WHERE t.plan_master_id = s.plan_master_id AND t.stage_code = 10)
  ) AS con_thieu_dong_10,
  (SELECT COUNT(*) FROM stage_plan t
    JOIN stage_plan s ON s.plan_master_id = t.plan_master_id AND s.code = t.predecessor_code AND s.stage_code = 7
    JOIN room r ON r.id = s.resourceId AND r.secondary_online = 0
    WHERE t.stage_code = 10 AND t.order_by = 7 AND t.required_room_code IS NULL
      AND t.created_date <=> s.created_date AND t.id > s.id + 50 AND t.start IS NOT NULL
  ) AS offline_con_gio_ly_thuyet;

COMMIT;
-- Nếu kết quả kiểm tra không như mong đợi: chạy ROLLBACK; thay cho COMMIT;
