<p>
    Tra cứu lịch Hiệu chuẩn / Bảo trì / Tiện ích đã thực hiện. Chọn khoảng ngày (<b>From / To</b>) và <b>Loại</b>. Bảng: Mã / Tên
    thiết bị lớn, Mã / Tên thiết bị con, Phòng, Thời gian thực hiện, Thời gian vệ sinh, Người thực hiện / ngày.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/lichSu/lich-su-hc-bt.png', 'caption' => 'Màn hình Lịch Sử › Lịch Sử HC - BT'])

<ul>
    <li><b>Thời Gian Bảo Trì / Hiệu Chuẩn / Tiện Ích</b> (tên cột theo Loại đang chọn): <b>Nhận phòng</b> và <b>Trả phòng BT</b>
        (HC / TI) - giờ ghi ở trang Thực Thi Sản Xuất. Mốc chưa có ghi <i>Chưa ghi nhận</i>.</li>
    <li><b>Thời Gian Vệ Sinh</b>: <b>Nhận phòng VS</b> và <b>Trả phòng VS</b> của lần vệ sinh sau bảo trì; lịch không có vệ sinh thì
        ghi <i>Không vệ sinh sau BT</i> (HC / TI). Nhãn mốc giờ cùng màu, cùng biểu tượng với Lịch Sử Sản Xuất.</li>
    <li><b>Người Thực Hiện/ Ngày</b>: người xác nhận và thời điểm.</li>
</ul>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>PMS không lấy kết quả Pass / Fail / Skip của thiết bị từ hệ thống hiệu chuẩn - bảo trì (CAL): bảng không còn cột
        <b>Kết Quả</b>. Lịch BT-HC-TI hoàn thành khi <b>Trả phòng</b> ở Thực Thi Sản Xuất. Bảng chỉ để xem, không có nút trả lịch
        về chưa hoàn thành.</div>
</div>
