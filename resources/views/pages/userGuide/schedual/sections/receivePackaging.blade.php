<p>
    Lịch nhận bao bì cho các lô Đóng gói đã có lịch: Mã / Tên sản phẩm, Số lô, Ngày dự kiến KCS, Qui cách, Phòng, Thời gian sản
    xuất, Thời gian vệ sinh. Chọn khoảng ngày bằng From / To hoặc « ».
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/nhan-bao-bi.png', 'caption' => 'Màn hình Lịch Sản Xuất › Lịch Nhận Bao Bì'])
<p class="text-muted small">Lô thẩm định và lô thu hồi dư phẩm có nhãn chữ <span class="badge badge-primary">Thẩm định</span> /
    <span class="badge badge-danger">Thu hồi dư phẩm</span> ở cột số lô.</p>
<ul>
    <li><b>Ngày Nhận Bao Bì</b>: hai ô ngày (bao bì sơ cấp và thứ cấp). Nhập ngày rồi bấm nút nhận để đánh dấu <b>đã nhận</b>
        (nút mờ khi đã nhận). Nút <i class="fas fa-history"></i> cạnh mỗi ô xem lịch sử thay đổi ngày (version, nguồn cập nhật).</li>
    <li><b>Trao Đổi Thông tin</b>: nhập nội dung, bấm <b>Gửi</b>.</li>
</ul>
