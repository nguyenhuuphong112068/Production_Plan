# Hướng dẫn sử dụng – thay đổi chờ cập nhật

Từ 10/12/2026 user yêu cầu **ngưng cập nhật Hướng Dẫn Sử Dụng mỗi lần sửa chức năng**: ghi thay đổi vào file này, khi user yêu cầu thì cập nhật một lần (sửa section, `updated_at` trong `UserGuideController::GUIDES`, chụp lại ảnh, chạy `php artisan pms:user-guide-check`), xong thì xoá mục đã làm.

Mỗi mục: ngày · mục hướng dẫn (`<khoá>#<id mục>`) · thay đổi người dùng thấy · việc cần làm.

## Đang chờ

- 12/12/2026 · (tuỳ chọn) ảnh chi tiết chưa chụp vì cần thao tác trên dữ liệu thật: hộp cảnh báo **ĐGTC Online**, nhãn **🧩 thiếu …** / đường nối chuỗi lô khi Ctrl + double-click, badge **Online / Offline** ở danh sách KHSX mục 10, hộp **Thêm phòng / Đổi phòng** theo tổ ở Danh sách nhân viên, thẻ khu ĐGTC khi công tắc *ĐGTC theo ĐGSC Online* BẬT (local đang TẮT). Chữ hướng dẫn đã mô tả đủ.

- 14/12/2026 · `phanQuyen#...` (bảng nhóm quyền đặc biệt), `userPolicy#overview`, `schedual#phan-quyen` · nhóm quyền mới **Offline SP Scheduler** (Người Lập Lịch ĐGTC Offline): trên Lịch Sản Xuất Chart chỉ sắp / kéo / xoá / Submit ĐGTC sau phòng ĐGSC Offline (chỉ vào khu liên kết, không trước khi ĐGSC xong) và Sự Kiện Khác ở khu ĐGTC; Khóa TTSX chỉ khu ĐGTC (nút *Khóa TTSX ĐGTC*) · sửa chữ + thêm dòng vào `App\Support\GuidePermissions` (như Weighing Scheduler).
- 14/12/2026 · `schedual` (mục mới cạnh `#sap-lich-can`, vd `#dgtc-offline`) · cụm nút **📦 ĐGTC Offline** trên Gantt (chỉ hiện ở phân xưởng có phòng ĐGSC Offline): *Ghép cặp* (phòng ĐGSC Offline nằm trên khu ĐGTC liên kết, huy hiệu 📦 cam trên lô ĐGSC chưa xếp ĐGTC, ☑ chọn hết), *Danh sách* (bảng lô, trạng thái ĐGSC / ĐGTC, ⚠ số lô bị đẩy lùi, tick + Gợi ý), *Gợi ý ĐGTC* (khối nháp tím ✎, chỉnh rồi 💾); nhãn treo **📦 Offline** / **⚠ Bị đẩy lùi** trên lịch ĐGTC · viết mục mới + chụp ảnh.
- 14/12/2026 · `lichSu#lich-su-san-xuat` · ô **Công đoạn** tách *Đóng Gói* thành **Đóng Gói Sơ Cấp** (7) và **Đóng Gói Thứ Cấp** (10), như trang Xác Nhận Hoàn Thành · thêm 1 câu liệt kê công đoạn (tuỳ chọn).
- 14/12/2026 · `baoCao#bao-cao-ngay` · card **Sản Lượng** tách dòng *ĐGSC - ĐGTC* thành **ĐGSC** (7) và **ĐGTC** (10, có sản lượng lý thuyết theo lịch khu ĐGTC); card **Phân Bố Tồn Kho** có thêm **Tổ ĐGTC** (khu ĐGTC tổ 8), tổ 7 đổi tên **ĐGSC**; file Excel theo trang · chụp lại ảnh Báo cáo ngày, sửa chữ nếu có liệt kê công đoạn.
- 14/12/2026 · `baoCao` (Báo Cáo Tuần / Tháng / OEE) · nhóm công đoạn *ĐGSC - ĐGTC* đổi tên **ĐGSC**, khu ĐGTC thành nhóm **ĐGTC** riêng (OEE hiện ngay; Tuần / Tháng chỉ hiện khi khu ĐGTC có công suất) · sửa chữ nếu có liệt kê công đoạn, chụp lại ảnh khi đã có dữ liệu ĐGTC.
- 14/12/2026 · `schedual#xep-tay` / mục ĐGSC → ĐGTC · ĐGSC Offline dời trễ (xếp tay, sắp lịch tự động) → ĐGTC Offline tự đẩy lùi, hộp cảnh báo sau khi lưu / sau sắp lịch tự động có dòng "ĐGTC Offline tự đẩy lùi…" · sửa chữ.

## Đã cập nhật

- 12/12/2026: cập nhật một lần toàn bộ danh sách chờ 10–12/12 (chữ + 37 ảnh chụp lại + `GuidePermissions`), `pms:user-guide-check` 0 cảnh báo.
