-- 18/12/2026: Định mức Cân NL khác (stage_code = 2) tạo từ 12/12/2026 bị gắn nhầm hậu tố "_S2"
-- (vd IS000000384_NA_216_2_S2) do WeighSplit::crossRoomSuffix coi phòng cân (room.stage_code = 1) là "phòng công đoạn khác".
-- Gantt tra mã "<BTP>_NA_<phòng>_2" nên kéo lô cân vào phòng đó báo "Thiếu Định Mức". Bỏ hậu tố "_S2".
-- Chạy được nhiều lần; không đổi dòng nào nếu đã có sẵn mã đúng (tránh trùng).

UPDATE quota q
LEFT JOIN quota d
       ON d.stage_code = 2
      AND d.process_code = LEFT(q.process_code, CHAR_LENGTH(q.process_code) - 3)
SET q.process_code = LEFT(q.process_code, CHAR_LENGTH(q.process_code) - 3)
WHERE q.stage_code = 2
  AND q.process_code LIKE '%\_S2'
  AND d.id IS NULL;
