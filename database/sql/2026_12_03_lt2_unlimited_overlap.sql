-- =====================================================================
-- 03/12/2026 - Phòng LT2 (Washing drying primary packaging material, PXTN) nhận lô gói đầu không giới hạn số lô.
-- room.max_parallel = 99 = "Không giới hạn" (RoomOccupancyService::PARALLEL_UNLIMITED).
-- Sửa được ở Dữ Liệu Gốc → Phòng Sản Xuất, ô "Số lô giữ phòng cùng lúc (gói đầu)". Chạy lại nhiều lần không sao.
-- =====================================================================

UPDATE room SET max_parallel = 99 WHERE code = 'LT2';
