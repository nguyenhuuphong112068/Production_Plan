<p>
    Mục <b>Lịch Sử Đăng Nhập</b> (mục thứ hai trong nhóm) mở <b>nhật ký thao tác</b> (Audit Trail): Thời Gian, Tên Người Dùng, Hoạt
    Động, Giá Trị Cũ, Giá Trị Mới - gồm đăng nhập thất bại / bị chặn và các thay đổi dữ liệu được ghi lại. Chọn <b>Từ ngày / Đến
    ngày</b> để xem (mặc định 3 ngày gần nhất). Nhật ký do phần mềm tự ghi, không màn hình nào sửa hay xoá được.
</p>

<h3>Những gì được ghi</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 260px">Nhóm</th><th>Hoạt Động (cột Hoạt Động)</th></tr></thead>
        <tbody>
            <tr><td>Đăng nhập</td><td><i>Login</i>, <i>Log Out</i>, <i>Login Failed</i> (sai mật khẩu lần n / bị khoá),
                <i>Login Blocked</i> (tài khoản đang khoá hoặc đã vô hiệu hoá), <i>ChangePassword</i>.</td></tr>
            <tr><td>Người dùng &amp; nhóm quyền<br><small class="text-muted">User Policy</small></td>
                <td><i>Tạo / Sửa / Vô hiệu hoá / Kích hoạt người dùng</i> (tên, nhóm quyền, phòng ban, tổ, mail; sửa có đặt lại mật
                    khẩu thì chỉ ghi <i>Đặt lại mật khẩu</i>, không ghi mật khẩu), <i>Tạo / Sửa / Vô hiệu hoá / Kích hoạt nhóm quyền</i>,
                    <i>Đổi quyền của nhóm</i>, <i>Đổi quyền riêng của người dùng</i> (giá trị cũ – mới Có / Không).</td></tr>
            <tr><td>Thực thi sản xuất</td><td><i>Nhận phòng</i>, <i>Trả phòng</i>, <i>Nhận / Trả phòng vệ sinh sau BT</i>,
                <i>Đổi sản phẩm</i>, các lần <i>Hoàn tác</i>, <i>Khóa / Mở khóa thực thi sản xuất</i>, <i>Tự khóa thực thi sản
                xuất</i>.</td></tr>
            <tr><td>Xác nhận hoàn thành</td><td><i>Xác nhận hoàn thành</i>, <i>Ghi nhận sản xuất</i>, <i>Xác nhận lô mất lịch lý thuyết</i>.</td></tr>
            <tr><td>Nhân sự</td><td><i>Khai báo sản phẩm</i> được phép của nhân viên (mã thêm / bỏ).</td></tr>
            <tr><td>Lịch sản xuất</td><td><i>Khôi phục bản sao lưu lịch</i> (phân xưởng, mã sao lưu, số lô đổi lịch, số lô đã Nhận
                phòng được giữ nguyên).</td></tr>
        </tbody>
    </table>
</div>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Không nằm trong nhật ký này: thay đổi <b>Dữ Liệu Gốc, Danh Mục, Định Mức, Kế Hoạch</b> xem ở nút / bảng <b>Lịch Sử</b> của
        từng màn hình (mỗi lần sửa là một phiên bản, có người sửa và thời điểm); thay đổi giờ / phòng của lịch xem ở
        <b>Lịch Sản Xuất › Lịch Sử Thay Đổi Lịch</b>.</div>
</div>
