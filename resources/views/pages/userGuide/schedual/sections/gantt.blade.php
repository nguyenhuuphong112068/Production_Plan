<p>
    Biểu đồ Gantt của phân xưởng đang chọn: mỗi dòng là một phòng sản xuất, mỗi thanh là một lô (hoặc lịch vệ sinh,
    lịch BT-HC-TI) đặt đúng giờ bắt đầu - kết thúc. Rê chuột lên mỗi nút để xem chú thích ngắn của nút đó.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/man-hinh-gantt.png', 'caption' => 'Màn hình Lịch Sản Xuất › Lịch Sản Xuất Chart'])

<h3>Thanh công cụ bên trái</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr><th style="width: 120px">Nút</th><th>Tác dụng</th></tr>
        </thead>
        <tbody>
            <tr><td>⏴ Hiện Tại ⏵</td><td>Lùi / về ngày hiện tại / tiến một khung thời gian.</td></tr>
            <tr><td>🔄</td><td>Làm mới dữ liệu lịch (chạy ngầm, giữ nguyên khung xem và vị trí cuộn).</td></tr>
            <tr><td>ℹ️</td><td>Ẩn / hiện bảng chú thích màu (xem <a href="#mau-canh-bao">Màu cảnh báo</a>).</td></tr>
            <tr><td>🙈 / 👀</td><td>Ẩn / hiện lịch vệ sinh.</td></tr>
            <tr><td>🧭</td><td>Hiện lịch lý thuyết của các lô đã hoàn thành (so với lịch thực tế).</td></tr>
            <tr><td>🔀</td><td>Bật / tắt chế độ tịnh tiến: kéo một lô thì các lô phía sau trong cùng phòng dời theo.</td></tr>
            <tr><td>📜</td><td>Bật / tắt hiện lịch sử thay đổi khi rê chuột lên lô.</td></tr>
            <tr><td>🔍</td><td>Bật / tắt hiện chi tiết lô khi rê chuột.</td></tr>
            <tr><td>🤖</td><td>Mở hộp thoại <a href="#hop-thoai-sap-lich">Sắp lịch tự động</a>.</td></tr>
            <tr><td>🗑️</td><td>Xoá lịch theo công đoạn hoặc theo phòng, từ một ngày trở đi (lô đã chạy không bị xoá).</td></tr>
            <tr><td>💾</td><td>Lưu các thay đổi kéo thả (hoặc <span class="ug-key">Ctrl</span> + <span class="ug-key">S</span>).</td></tr>
            <tr><td>🚫</td><td>Xoá các lịch đang được chọn.</td></tr>
            <tr><td>👁️</td><td>Hiện thông tin thêm trên thanh lô: lý do đổi màu, mã chiến dịch.</td></tr>
            <tr><td>✅</td><td>Chấp nhận lô quá hạn biệt trữ: chọn lịch rồi bấm nút.</td></tr>
            <tr><td>🚿</td><td>Xác định lịch thẩm định vệ sinh: chọn lịch rồi bấm nút.</td></tr>
            <tr><td>🆚</td><td>Đổi cấp vệ sinh của các lịch đang chọn.</td></tr>
            <tr><td>👥</td><td>Ẩn / hiện phân công nhân sự tại từng phòng.</td></tr>
        </tbody>
    </table>
</div>

<h3>Thanh công cụ bên phải</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr><th style="width: 120px">Nút</th><th>Tác dụng</th></tr>
        </thead>
        <tbody>
            <tr><td>📤</td><td><b>Submit lịch</b>: sắp lịch xong bấm để các bộ phận khác thấy lịch mới.</td></tr>
            <tr><td>Cỡ chữ, ô tìm</td><td>Đổi cỡ chữ trên thanh lô; tìm nhanh lô.</td></tr>
            <tr><td>Slot</td><td>Đổi độ chia thời gian của khung Tuần / Tháng / Khoảng (1 giờ hoặc 4 giờ).</td></tr>
            <tr><td>Ngày / Tuần / Tháng / 3 Tháng</td><td>Đổi khung thời gian hiển thị. Khung 3 tháng tải nhiều dữ liệu, mở chậm hơn.</td></tr>
            <tr><td>Khoảng</td><td>Chọn khung thời gian tuỳ ý: nhập <b>Từ ngày</b> – <b>Đến ngày</b> (tính cả ngày cuối, tối đa 3 tháng)
                rồi bấm <b>Xem</b>. Nút ⏴ / ⏵ dịch cả khoảng đi đúng bằng độ dài của nó; <b>Hiện Tại</b> đưa khoảng về bắt đầu từ hôm nay.</td></tr>
            <tr><td>KHSX</td><td>Mở <a href="#danh-sach-khsx">danh sách kế hoạch đang chờ sắp lịch</a> (kéo lô từ đây thả vào phòng để
                <a href="#sap-lich-thu-cong">sắp lịch thủ công</a>).</td></tr>
            <tr><td>⛶</td><td>Toàn màn hình.</td></tr>
        </tbody>
    </table>
</div>

<p>
    Thanh trên cùng (phía trên thanh công cụ) gồm hai ô lọc <b>công đoạn</b> và <b>phòng</b> (chọn nhiều mục thì ô ghi số mục,
    vd <i>6 công đoạn</i>, <i>84 phòng</i>; chọn một mục thì hiện tên mục đó), nút <b>Khóa TTSX</b>, rồi các nhãn trạng thái
    như <b>Lô đang chọn</b>, <b>Lịch chưa submit</b>, <b>Tồn BTP</b>, <b>Chỗ trùng giờ</b>... nằm nối nhau (màn hình hẹp thì xuống hàng). Các nhãn
    <b>Sự Kiện Đen</b>, <b>Lịch chưa submit</b>, <b>Tồn BTP</b>, <b>Lịch trùng khuôn</b>, <b>Chỗ trùng giờ</b> chỉ hiện với
    người dùng có nhóm quyền <b>Admin</b> hoặc <b>Schedualer</b>. Cuối hàng là cụm <b>⚖ Sắp lịch cân</b> để
    <a href="#sap-lich-can">sắp lịch cân bán tự động</a> và cụm <b>📦 ĐGTC Offline</b> để <a href="#dgtc-offline">sắp lịch
    ĐGTC Offline</a> (chỉ hiện ở phân xưởng có phòng ĐGSC Offline).
</p>
<p>
    Nút <b>Tồn BTP</b> (<i>thử nghiệm</i>, cần thêm quyền xem dòng tồn BTP) bật chế độ xem tồn bán thành phẩm trên Gantt, chỉ hiện
    khi xem <b>slot 1 ngày</b>: đầu mỗi nhóm Định Hình / Bao Phim / Đóng Gói có dòng <b>Σ Tổng tồn chờ</b> (tồn chờ vào công đoạn
    lúc 06:00 từng ngày, kể cả phần chưa xếp phòng), dưới mỗi phòng có dòng <b>↳ Tồn chờ vào</b>. Bấm một con số: lô nguồn sáng
    màu cam, lô sẽ dùng phần tồn đó sáng màu xanh, lịch khác mờ đi, kèm bảng chi tiết. Dòng tồn chỉ để xem, không thả lô vào được.
</p>

<h3>Nút Khóa TTSX (phím tắt <span class="ug-key">Ctrl</span> + <span class="ug-key">L</span>)</h3>
<p>
    Nằm ở thanh trên cùng, bên phải hai ô lọc công đoạn và phòng; chỉ hiện với người được sắp lịch của phân xưởng đang xem.
</p>
<ul>
    <li><i class="fas fa-lock-open"></i> <b>Khóa TTSX</b> (xám): đang mở. Bấm nút là <b>khoá ngay</b> (không hỏi xác nhận):
        chặn Nhận / Trả phòng ở trang Thực Thi Sản Xuất trong lúc sắp lịch thủ công.</li>
    <li><i class="fas fa-lock"></i> <b>Đang khóa TTSX</b> (đỏ): đang khoá. Bấm nút là <b>mở khoá ngay</b>. Rê chuột lên nút
        để xem ai khoá, khoá lúc nào và giờ tự mở.</li>
    <li>Bấm nút hay <span class="ug-key">Ctrl</span> + <span class="ug-key">L</span> đều như nhau; kết quả báo ở góc trên bên phải.</li>
    <li>Nhóm quyền <b>Weighing Scheduler</b> thấy nút <b>Khóa TTSX cân</b>, chỉ khoá các phòng cân. Nhóm quyền
        <b>Offline SP Scheduler</b> thấy nút <b>Khóa TTSX ĐGTC</b>, chỉ khoá các khu ĐGTC.</li>
    <li>Phím tắt dùng được cả khi đang mở danh sách KHSX hoặc đang gõ trong ô tìm; không có tác dụng khi đang mở một hộp thoại.
        Con trỏ đang ở thanh địa chỉ của trình duyệt thì bấm vào trang trước rồi mới dùng phím tắt.</li>
</ul>
<p>Cách khoá hoạt động và khi nào phần mềm tự khoá: xem <a href="#chinh-lich-tay">Chỉnh lịch trên Gantt</a>.</p>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Phòng đang có lô đã <b>Nhận phòng</b> (trang Thực Thi Sản Xuất) hiện thêm thanh "phòng đang bận" chỉ để xem:
        không chọn, không kéo, không sửa được thanh này.</div>
</div>
