<p>
    Tra cứu mọi lần thay đổi lịch sản xuất: ai đổi, khi nào, lý do (sắp lịch tự động, kéo thả, tịnh tuyến, dời BT, khôi phục bản sao lưu...).
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/lich-su-thay-doi.png', 'caption' => 'Màn hình Lịch Sản Xuất › Lịch Sử Thay Đổi Lịch'])
<p class="text-muted small">Lô thẩm định và lô thu hồi dư phẩm có nhãn chữ <span class="badge badge-primary">Thẩm định</span> /
    <span class="badge badge-danger">Thu hồi dư phẩm</span> ở cột số lô.</p>
<ol class="ug-steps">
    <li>Chọn khoảng ngày (<b>Từ ngày / Đến ngày</b>, hoặc nhanh <i>7 ngày, 30 ngày, Tháng này, Năm nay</i>), bấm <b>Lọc</b>.</li>
    <li>Bảng gom theo ngày: Ngày Thay Đổi, Số Lần Thay Đổi, Lý Do, Người Thay Đổi. Bấm <b>Chi Tiết</b> để xem từng lô.</li>
    <li>Chi tiết: Mã / Tên sản phẩm, Số lô, Công đoạn, Phòng, Thời gian sản xuất, Thời gian vệ sinh, Người thay đổi / Thời điểm,
        <b>Version</b> - so sánh các phiên bản để thấy giờ trước và sau.</li>
</ol>
<p class="text-muted small">Màn hình chỉ hiện với tài khoản có quyền xem lịch sử thay đổi lịch.</p>
