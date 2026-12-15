# Hướng dẫn sử dụng – thay đổi chờ cập nhật

Từ 10/12/2026 user yêu cầu **ngưng cập nhật Hướng Dẫn Sử Dụng mỗi lần sửa chức năng**: ghi thay đổi vào file này, khi user yêu cầu thì cập nhật một lần (sửa section, `updated_at` trong `UserGuideController::GUIDES`, chụp lại ảnh, chạy `php artisan pms:user-guide-check`), xong thì xoá mục đã làm.

Mỗi mục: ngày · mục hướng dẫn (`<khoá>#<id mục>`) · thay đổi người dùng thấy · việc cần làm.

## Đang chờ

- 12/12/2026 · (tuỳ chọn) ảnh chi tiết chưa chụp vì cần thao tác trên dữ liệu thật: hộp cảnh báo **ĐGTC Online**, nhãn **🧩 thiếu …** / đường nối chuỗi lô khi Ctrl + double-click, badge **Online / Offline** ở danh sách KHSX mục 10, hộp **Thêm phòng / Đổi phòng** theo tổ ở Danh sách nhân viên, thẻ khu ĐGTC khi công tắc *ĐGTC theo ĐGSC Online* BẬT (local đang TẮT). Chữ hướng dẫn đã mô tả đủ.

- 14/12/2026 · (tuỳ chọn) ảnh chi tiết `schedual#dgtc-offline` chưa chụp vì cần dữ liệu thật: nhãn **⚠ Bị đẩy lùi** trên lịch ĐGTC (local chưa có lô bị đẩy), huy hiệu 📦 **cam** trên lô ĐGSC chưa xếp ĐGTC ở khung đang xem. Chữ hướng dẫn đã mô tả đủ.

## Đã cập nhật

- 12/12/2026: cập nhật một lần toàn bộ danh sách chờ 10–12/12 (chữ + 37 ảnh chụp lại + `GuidePermissions`), `pms:user-guide-check` 0 cảnh báo.
- 14/12/2026: cập nhật một lần danh sách chờ 14/12 (Offline SP Scheduler, mục mới `schedual#dgtc-offline`, Báo cáo ĐGSC / ĐGTC, Lịch sử, Định mức ĐGTC theo ĐGSC Online, phần đầu Gantt, Sắp lịch cân gọn; 14 ảnh + 3 ảnh mới), `pms:user-guide-check` 0 cảnh báo.
