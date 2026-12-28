# Hướng dẫn sử dụng – thay đổi chờ cập nhật

Từ 10/12/2026 user yêu cầu **ngưng cập nhật Hướng Dẫn Sử Dụng mỗi lần sửa chức năng**: ghi thay đổi vào file này, khi user yêu cầu thì cập nhật một lần (sửa section, `updated_at` trong `UserGuideController::GUIDES`, chụp lại ảnh, chạy `php artisan pms:user-guide-check`), xong thì xoá mục đã làm.

Mỗi mục: ngày · mục hướng dẫn (`<khoá>#<id mục>`) · thay đổi người dùng thấy · việc cần làm.

## Đang chờ

- 12/12/2026 · (tuỳ chọn) ảnh chi tiết chưa chụp vì cần thao tác trên dữ liệu thật: hộp cảnh báo **ĐGTC Online**, nhãn **🧩 thiếu …** / đường nối chuỗi lô khi Ctrl + double-click, badge **Online / Offline** ở danh sách KHSX mục 10, hộp **Thêm phòng / Đổi phòng** theo tổ ở Danh sách nhân viên, thẻ khu ĐGTC khi công tắc *ĐGTC theo ĐGSC Online* BẬT (local đang TẮT). Chữ hướng dẫn đã mô tả đủ.

- 14/12/2026 · (tuỳ chọn) ảnh chi tiết `schedual#dgtc-offline` chưa chụp vì cần dữ liệu thật: nhãn **⚠ Bị đẩy lùi** trên lịch ĐGTC (local chưa có lô bị đẩy), huy hiệu 📦 **cam** trên lô ĐGSC chưa xếp ĐGTC ở khung đang xem. Chữ hướng dẫn đã mô tả đủ.

- 17/12/2026 · (tuỳ chọn) ảnh chưa chụp vì DB local chưa có dữ liệu: Gantt có ngày PX đi làm (nền xanh lá – bảng off_days_exception local trống), hộp thoại Khai báo nhóm API / bảng BTP sử dụng, huy hiệu 📦 đỏ / nhãn ⛔ thiếu định mức ĐGTC. Chữ hướng dẫn đã mô tả đủ.

- 24/12/2026 · `phanQuyen` (mục Audit Trail / 21 CFR) · Audit Trail nay ghi thêm: tạo / sửa / vô hiệu hoá / kích hoạt người dùng, tạo / sửa / vô hiệu hoá nhóm quyền, đổi quyền của nhóm, đổi quyền riêng của người dùng (có giá trị cũ – mới, không ghi mật khẩu). Khoá tài khoản sau 2 lần nhập sai (`AUTH_MAX_LOGIN_ATTEMPTS`, hướng dẫn tự hiện theo cấu hình). Gantt: nhập sai mật khẩu xác nhận 2 lần (tạo / xoá mã chiến dịch, sắp xếp lại) phải chờ 15 phút. Việc: bổ sung chữ.

- 28/12/2026 · `schedual` (sao lưu / khôi phục, tịnh tuyến) · Khôi phục bản sao lưu: giữ nguyên lô đã Nhận phòng, đẩy lui ngay lô đè lên phòng đang mở, thông báo số lô đổi / giữ / đẩy (còn phòng chưa xếp thì lệnh quét làm nốt trong khoảng 15 phút), ghi Lịch sử thay đổi + Audit Trail. Lượt quét mỗi giờ: phòng đang mở chưa quá giờ vẫn đẩy lô sau bắt đầu trước giờ dự kiến trả phòng từ 30 phút. Việc: bổ sung chữ.

## Đã cập nhật

- 12/12/2026: cập nhật một lần toàn bộ danh sách chờ 10–12/12 (chữ + 37 ảnh chụp lại + `GuidePermissions`), `pms:user-guide-check` 0 cảnh báo.
- 14/12/2026: cập nhật một lần danh sách chờ 14/12 (Offline SP Scheduler, mục mới `schedual#dgtc-offline`, Báo cáo ĐGSC / ĐGTC, Lịch sử, Định mức ĐGTC theo ĐGSC Online, phần đầu Gantt, Sắp lịch cân gọn; 14 ảnh + 3 ảnh mới), `pms:user-guide-check` 0 cảnh báo.
- 15/12/2026: `dinhMuc` (Định mức sản xuất): phòng ĐGSC Offline không còn ảnh hưởng ĐGTC, khu nhận nhiều phòng ĐGSC chỉ phòng Online cập nhật – sửa chữ trực tiếp (không đổi ảnh).
- 17/12/2026: cập nhật một lần danh sách chờ 15–17/12 (mục mới `duLieuGoc#ngay-lam-viec-ngoai-le`, `danhMuc#api`; nhiều nhóm quyền = hợp quyền ở phanQuyen / userPolicy / schedual#phan-quyen / GuidePermissions (thêm `category_api_update`, bỏ "nhóm quyền chính"); BTP/TP phân loại theo API; Định mức ĐGTC theo Online + Xuất Excel; ĐGTC Offline bỏ nút Danh sách, thiếu định mức; Đã ĐGSC / Đã ĐGTC; lịch sử số lô thực tế; số lô Cân NL; nút 👤🕒 Lịch công tác; 13 ảnh chụp lại / mới, xoá ảnh dgtc-offline-danh-sach), `pms:user-guide-check --all` 0 cảnh báo.
- 22/12/2026: `lichSu#lich-su-hc-bt` – bỏ cột Kết Quả / nút Return, thêm cột Thời Gian HC/BT/TI (Nhận / Trả phòng) và Thời Gian Vệ Sinh, ghi chú PMS không lấy kết quả CAL; chụp lại ảnh (khổ 1950, khai `shots` trong toc); lichHcBt rà lại – không nhắc đồng bộ CAL nên chỉ touch; `pms:user-guide-check --all` 0 cảnh báo.
