<p>Đăng nhập xong, phần mềm mở <b>Trang chủ</b>. Từ đây chọn chức năng trên menu bên trái.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/batDau/trang-chu.png', 'caption' => 'Màn hình Trang Chủ & Thanh Trên Cùng'])

<h3>Hai trạng thái của Trang chủ</h3>
<p>
    Góc phải phía trên có công tắc <b><i class="fas fa-cube"></i> Trang chủ | <i class="fas fa-bell"></i> Thông báo</b> (số bên
    cạnh = số thông báo chưa xem). Vào Trang chủ luôn hiện nền 3D; bảng thẻ thông báo <b>chỉ mở khi bấm Thông báo</b>, không tự
    mở và không nhớ lần trước.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/batDau/trang-chu-thong-bao.png', 'caption' => 'Trang chủ ở chế độ Thông báo: bảng thẻ thông báo chưa xem'])
<ul>
    <li>Bảng thẻ <b>Thông báo chưa xem</b> chỉ hiện thông báo <b>chưa xem</b> (tối đa 200 thông báo mới nhất), mỗi thông báo một thẻ.</li>
    <li>Dòng lọc theo loại thông báo: <i>Tất cả</i> và từng loại, kèm số lượng.</li>
    <li>Bấm vào thẻ (hoặc <b>Mở chi tiết</b>): mở chi tiết / màn hình liên quan và đánh dấu đã xem. Nút
        <b><i class="fas fa-check"></i> Đã xem</b> trên thẻ: chỉ đánh dấu đã xem.</li>
    <li>Nút <b>Đã xem tất cả</b> (đang lọc một loại thì thành <b>Đã xem nhóm này (n)</b>); nút <i class="fas fa-sync-alt"></i> làm mới.</li>
    <li>Thông báo đã xem vẫn xem lại được trong lịch sử ở chuông trên thanh trên cùng.</li>
</ul>

<h3>Thanh trên cùng</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 160px">Thành phần</th><th>Tác dụng</th></tr></thead>
        <tbody>
            <tr><td><i class="fas fa-bars"></i></td><td>Thu gọn / mở rộng menu trái (thu gọn chỉ còn biểu tượng, rê chuột vào để bung ra).</td></tr>
            <tr><td>Tiêu đề giữa</td><td>Tên màn hình đang mở.</td></tr>
            <tr><td><i class="fas fa-question-circle" style="color:#CDC717;font-size:1.2rem"></i></td>
                <td><b>Hướng dẫn</b>: mở đúng mục hướng dẫn của màn hình đang xem (tab mới). Màn hình chưa có hướng dẫn riêng thì mở danh sách hướng dẫn. Chỉ hiện với tài khoản có quyền <b>Xem Hướng Dẫn Sử Dụng</b>.</td></tr>
            <tr><td><i class="far fa-bell" style="color:#CDC717;font-size:1.2rem"></i></td><td><b>Thông báo</b> (lịch sử): số trên chuông là thông báo chưa đọc; nhãn đỏ <i>@ Nhắc tên</i> khi có người nhắc tới bạn. Bấm chuông mở danh sách, bấm một thông báo để đánh dấu đã đọc và mở màn hình liên quan. Cuối danh sách có <b>Xem thêm thông báo cũ hơn</b>: mỗi lần bấm mở thêm 20 thông báo.</td></tr>
            <tr><td>👤 / 🛡️</td><td>Họ tên và <b>mọi nhóm quyền</b> của tài khoản đang đăng nhập, nối bằng dấu + (vd <i>Leader + Offline SP Scheduler</i>).</td></tr>
            <tr><td><i class="fas fa-sign-out-alt text-primary"></i></td><td>Đăng xuất.</td></tr>
        </tbody>
    </table>
</div>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Thông báo tự động hiện có: lô chưa được sắp lịch (gửi người lập lịch mỗi ngày từ 08:00), nhắc lấy mẫu thẩm định,
        đề nghị thay đổi kế hoạch... Mỗi thông báo dẫn tới màn hình xử lý.</div>
</div>
