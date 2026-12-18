<p>
    Xác nhận lô đã hoàn thành ở từng công đoạn, kèm thời gian thực tế, sản lượng và số thùng. Chọn công đoạn ở ô chọn đầu trang
    (Cân NL, Cân NL Khác / Xử lý Bao Bì, Pha Chế, Trộn Hoàn Tất, Định Hình, Bao Phim, <b>Đóng Gói Sơ Cấp</b>, <b>Đóng Gói Thứ
    Cấp</b>). Lô ĐGTC hiện ở mục Đóng Gói Thứ Cấp sau khi Nhận phòng ở khu ĐGTC.
</p>
<p>
    Trang <b>chỉ hiện lô đã Nhận phòng</b>. Lô chưa hiện trong danh sách thì <b>Nhận phòng</b> trước ở trang
    <a href="#thuc-thi-san-xuat">Thực Thi Sản Xuất</a>, rồi tải lại trang này.
    <b>Sự kiện khác</b> (công đoạn 9) không có ở trang này: Trả phòng lần cuối tự xác nhận hoàn thành.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/xac-nhan-hoan-thanh.png', 'caption' => 'Màn hình Lịch Sản Xuất › Xác Nhận Hoàn Thành'])

<h3>Trên mỗi dòng lô</h3>
@include('pages.userGuide.shared.fields', ['fields' => [
    ['Số lô', false, 'Chỉ hiển thị, không nhập được. Ở công đoạn Cân NL số lô chữ đỏ: bấm ✓ lần đầu thì chính số lô đó được chốt làm <b>số lô thực tế</b>. Cần đổi số lô thì sửa ở Kế Hoạch › Kế Hoạch Sản Xuất trước khi xác nhận.'],
    ['Phòng Sản Xuất', true, 'Phòng đã Nhận phòng (chỉ hiển thị, không đổi được). Riêng lô mất lịch lý thuyết và mất phòng thì chọn lại được.'],
    ['Thời gian sản xuất', true, 'Ba ô có nhãn màu ở đầu: <b>Nhận phòng</b> (xanh dương, mặc định lấy giờ Nhận phòng), <b>BĐCM</b> (xanh lá, lúc bắt đầu tạo ra sản lượng), <b>Kết thúc ca/lô</b> (cam, hết ca / hết ngày làm việc / kết lô). Rê chuột vào nhãn để xem giải thích. Ô nền xám có <i class="fas fa-lock"></i> là đã khoá (giờ đã ghi ở trang Thực Thi Sản Xuất hoặc lô chưa sắp lịch).'],
    ['Sản Lượng Thực Tế', true, 'Sản lượng của lô ở công đoạn này.'],
    ['Số Thùng', false, ''],
    ['Ghi Chú', false, ''],
    ['Thời gian vệ sinh', false, '<b>BĐVS</b> (xanh ngọc, lúc bắt đầu vệ sinh) và <b>Trả phòng</b> (tím). Trả phòng = lúc Trả phòng ở trang Thực Thi Sản Xuất (chỉ hiển thị, không sửa).'],
]])

<h3>PC / THT nhiều lần: chỉ xác nhận lần chính</h3>
<p>
    Lô khai Pha Chế / Trộn Hoàn Tất nhiều lần (Danh Mục › Bán Thành Phẩm) chỉ hiện <b>lần chính</b> ở trang này: lần có khối lượng
    lớn nhất; các lần bằng nhau (Nối tiếp, hoặc Song song 1:1) thì lấy <b>lần sau cùng</b> (vd THT3). Dòng có nhãn
    <span class="badge badge-primary">&lt;tên lần&gt; · 100% cỡ lô</span> và dòng chữ <i>Sự kiện con không cần xác nhận (tự hoàn
    thành lúc Trả phòng): TĐN ✓, Cán ép</i>.
</p>
<ul>
    <li>Ô <b>Sản Lượng Thực Tế</b> mặc định bằng cả lô, giới hạn 105% tính trên cả lô.</li>
    <li>Các lần còn lại (sự kiện con) không cần và không được xác nhận ở đây: Trả phòng ở trang Thực Thi Sản Xuất là tự hoàn
        thành.</li>
    <li>Cân NL nhiều lần vẫn xác nhận <b>từng lần</b> như cũ.</li>
</ul>

<h3>ĐGTC ghi theo ĐGSC</h3>
<p>
    Khi công tắc <b>ĐGTC theo ĐGSC Online</b> đang BẬT (trang Thực Thi Sản Xuất, chỉ Admin), bấm ✓ / ✓✓ lô ĐGSC ở phòng Online
    thì lô ĐGTC cùng lô được ghi <b>y hệt</b> thời gian, sản lượng, số thùng, ghi chú và trạng thái hoàn thành; thông báo có thêm
    <i>· ĐGTC &lt;khu&gt; ghi theo</i>.
</p>

<h3>Lô mất lịch lý thuyết</h3>
<p>Lô công đoạn Pha Chế → Đóng Gói <b>đã ghi nhận sản xuất</b> (<i class="fas fa-check"></i>) nhưng lịch lý thuyết hoặc phòng bị xoá về
    sau vẫn xác nhận tiếp được: kiểm tra <b>Phòng Sản Xuất</b> (phần mềm chọn sẵn phòng trong
    lịch sử lịch), nhập <b>BĐVS</b> và <b>Trả phòng</b> rồi bấm <b>Ghi Nhận Toàn Bộ</b>. Để <b>BĐCM</b> bằng <b>Kết thúc ca/lô</b> thì sản
    lượng đã ghi giữ nguyên. Lô chưa ghi nhận sản xuất mà chưa sắp lịch vẫn bị khoá (nhãn đỏ).</p>

<h3>Hai nút xác nhận</h3>
<ul>
    <li><b>Ghi Nhận Sản Xuất</b> (<i class="fas fa-check"></i>): ghi phần sản xuất, chưa chốt vệ sinh.</li>
    <li><b>Ghi Nhận Toàn Bộ</b> (<i class="fas fa-check"></i><i class="fas fa-check"></i>): chốt cả sản xuất và vệ sinh, lô
        <i>✓ Đã hoàn thành</i>. Phần mềm kiểm tra trùng giờ trong phòng, phòng và thời gian hợp lệ trước khi lưu.</li>
</ul>
<p>Lô đã xác nhận có thể xem lịch sử các phiên bản (Versions, Lý Do). Bấm ✓ / ✓✓ không dịch lịch; lịch được dịch khi Trả phòng
    nếu công tắc tịnh tuyến đang bật (xem <a href="#tinh-tuyen-lich">Tịnh tuyến lịch</a>).</p>
