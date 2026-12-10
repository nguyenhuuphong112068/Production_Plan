-- GỠ dữ liệu do 2026_12_10_clone_dgsc_to_dgtc_stage_plan.sql tạo (10/12/2026).
-- Xoá các dòng stage_plan _10 (ĐGTC) được nhân bản từ dòng _7, và trả nextcessor_code của dòng _7 về NULL
-- (file nhân bản chỉ nối _7 → _10 khi nextcessor_code đang NULL / rỗng).
--
-- Nhận diện dòng nhân bản (không có cột đánh dấu riêng):
--   * stage_code = 10, order_by = 7, required_room_code IS NULL, predecessor_code = code một dòng _7 cùng lô;
--   * created_date chép y dòng _7;
--   * id nằm xa dòng _7 (> 50): dòng nhân bản sinh sau, một lượt INSERT; dòng _10 do Gửi kế hoạch tạo nằm sát dòng _7.
-- Lô Gửi kế hoạch sau 08/12/2026 (có sẵn _10 thật) KHÔNG bị xoá.
-- Nên sao lưu bảng stage_plan trước khi chạy.

DROP TABLE IF EXISTS tmp_undo_dgtc;
CREATE TABLE tmp_undo_dgtc (   -- bảng tạm thường (MariaDB không cho dùng TEMPORARY 2 lần trong 1 câu), xoá ở cuối file
  id BIGINT UNSIGNED PRIMARY KEY,
  code VARCHAR(100),
  pred_id BIGINT UNSIGNED
);
INSERT IGNORE INTO tmp_undo_dgtc (id, code, pred_id)
SELECT t.id, t.code, s.id
FROM stage_plan t
JOIN stage_plan s ON s.code = t.predecessor_code AND s.plan_master_id = t.plan_master_id AND s.stage_code = 7
WHERE t.stage_code = 10
  AND t.order_by = 7
  AND t.required_room_code IS NULL
  AND t.created_date <=> s.created_date
  AND t.id > s.id + 50;

-- ===================================================================== 0) XEM TRƯỚC
-- Số dòng sẽ xoá (lúc chạy nhân bản trên local là 6.337) và khoảng id: nên là MỘT khối id liền nhau
SELECT COUNT(*) AS so_dong_xoa, MIN(id) AS id_nho_nhat, MAX(id) AS id_lon_nhat,
       MAX(id) - MIN(id) + 1 AS do_rong_khoang_id
FROM tmp_undo_dgtc;

-- Dòng _10 còn lại sau khi xoá (do Gửi kế hoạch tạo), để đối chiếu
SELECT COUNT(*) AS dong_10_giu_lai
FROM stage_plan t
WHERE t.stage_code = 10 AND t.id NOT IN (SELECT id FROM tmp_undo_dgtc);

-- Dữ liệu đã ghi lên dòng nhân bản sau khi nhân bản (phân công, sản lượng, lịch sử...) – sẽ bị xoá theo
SELECT 'yields' AS bang, COUNT(*) AS so_dong FROM yields WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'assignments', COUNT(*) FROM assignments WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'assignment_activities', COUNT(*) FROM assignment_activities WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'assignment_cancellations', COUNT(*) FROM assignment_cancellations WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'calibration_maintenance_assessment', COUNT(*) FROM calibration_maintenance_assessment WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'stage_plan_bkc', COUNT(*) FROM stage_plan_bkc WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'stage_plan_history', COUNT(*) FROM stage_plan_history WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'stage_plan_reroute_log', COUNT(*) FROM stage_plan_reroute_log WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc)
UNION ALL SELECT 'stage_plan_returns', COUNT(*) FROM stage_plan_returns WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);

-- ===================================================================== 1) XOÁ
START TRANSACTION;

DELETE FROM yields                             WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM assignment_activities              WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM assignment_cancellations           WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM assignments                        WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM calibration_maintenance_assessment WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM stage_plan_bkc                     WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM stage_plan_history                 WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM stage_plan_reroute_log             WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);
DELETE FROM stage_plan_returns                 WHERE stage_plan_id IN (SELECT id FROM tmp_undo_dgtc);

-- Trả dòng _7 về như trước khi nhân bản (chỉ dòng đang trỏ tới dòng _10 bị xoá)
UPDATE stage_plan s
JOIN tmp_undo_dgtc x ON x.pred_id = s.id
SET s.nextcessor_code = NULL
WHERE s.stage_code = 7 AND s.nextcessor_code = x.code;

DELETE s FROM stage_plan s JOIN tmp_undo_dgtc x ON x.id = s.id;

-- Kiểm tra trước khi COMMIT: mong đợi 0 và 0
SELECT
  (SELECT COUNT(*) FROM stage_plan s JOIN tmp_undo_dgtc x ON x.id = s.id) AS con_dong_10_nhan_ban,
  (SELECT COUNT(*) FROM stage_plan s JOIN tmp_undo_dgtc x ON x.pred_id = s.id WHERE s.nextcessor_code = x.code) AS dong_7_con_tro_10;

COMMIT;
-- Nếu kết quả kiểm tra không như mong đợi: chạy ROLLBACK; thay cho COMMIT;

DROP TABLE IF EXISTS tmp_undo_dgtc;
