<p>
    Danh sách <b>kế hoạch tháng</b> của phân xưởng đang chọn. Mỗi dòng cho biết tình trạng, người gửi, sản lượng lý thuyết và
    tiến độ sản xuất (số lô Chưa Làm, Đã Cân, Đã PC, Đã THT, Đã ĐH, Đã BP, <b>Đã ĐGSC</b>, <b>Đã ĐGTC</b>, Hủy - bấm số để xem danh sách lô).
    <b>Đã ĐGSC</b> = xong Đóng gói sơ cấp nhưng chưa xong ĐGTC, vẫn tính là <i>kế hoạch chưa hoàn tất đóng gói</i>;
    <b>Đã ĐGTC</b> = hoàn tất đóng gói (lô không có ĐGTC thì xong ĐGSC là đủ).
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/keHoach/ke-hoach-san-xuat.png', 'caption' => 'Màn hình Kế Hoạch › Kế Hoạch Sản Xuất'])

<h3>Màn hình danh sách kế hoạch</h3>
<ul>
    <li><span class="btn btn-sm btn-success ug-ui">Thêm Kế Hoạch</span>: nhập <b>Tên Kế Hoạch</b>, <b>Tháng</b>, <b>Năm</b>.</li>
    <li><b>Tìm Kiếm</b>: tìm lô trên mọi kế hoạch.</li>
    <li>Nút <b>Phân bổ Thiết bị</b>: giờ máy cần theo kế hoạch so với năng lực thiết bị.</li>
    <li>Các bảng tổng hợp: <i>Tổng Hợp Kế Hoạch Theo Tháng KCS</i>, <i>Tổng Hợp Tiến Độ Theo Tháng (Thực Tế)</i> (cột Đóng Gói
        tách <b>ĐGSC</b> / <b>ĐGTC</b>), biểu đồ tương quan (chọn được Đóng Gói Sơ Cấp hoặc Thứ Cấp), <i>Danh Sách Lịch Chưa
        Sắp</i> theo công đoạn.</li>
    <li>Bấm nút ở cột <b>Chi Tiết</b> để mở danh sách lô của kế hoạch.</li>
</ul>

<h3>Thêm lô (nút Thêm trong kế hoạch)</h3>
<ol class="ug-steps">
    <li>Chọn sản phẩm (danh mục thành phẩm): Mã BTP, Mã TP, Qui Cách - Thị Trường, Tên Sản Phẩm, Cỡ Lô tự điền. Sản phẩm có
        danh mục BTP còn <span class="badge badge-warning">Chờ chấp nhận BTP</span> thì chưa chọn được (xem Danh Mục › Bán
        Thành Phẩm › Chấp nhận danh mục).</li>
    <li>Nhập các ô dưới đây rồi <b>Lưu</b>. Phần mềm hiện công thức nguyên liệu / bao bì của sản phẩm để chọn.</li>
</ol>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/keHoach/ke-hoach-san-xuat-form.png', 'caption' => 'Hộp thoại thêm mới - Kế Hoạch Sản Xuất (Tháng)'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Số lô', true, 'Số lô cần tạo.'],
    ['Ngày dự kiên KCS', true, 'Ngày cần hàng. Lịch Sản Xuất tô đỏ lô kết thúc trễ hơn ngày này.'],
    ['Lô Thẩm Định', false, 'Đánh dấu lô thẩm định (<i>Lô thứ nhất / thứ hai / thứ ba</i>; nhập số lô trước). Lô thẩm định chờ kiểm nghiệm lâu hơn khi sắp lịch.'],
    ['SẢN PHẨM KHUYẾN MÃI', false, 'Hàng khuyến mãi được sắp lịch sau cùng.'],
    ['Mức Độ Ưu Tiên', true, '<b>1</b>: Hàng gấp, hàng thầu · <b>2</b>: Hàng gấp, sắp hết số đăng ký · <b>3</b>: Hàng sản xuất dự trù theo kế hoạch bán hàng, đăng ký thuốc · <b>4</b>: Hàng không cần gấp.'],
    ['Ngày có đủ nguyên liệu Pha Chế', false, 'Để trống nếu chưa xác định. <b>Lô chưa có ngày này thì chưa được sắp lịch tự động.</b>'],
    ['Ngày có đủ bao bì đóng gói', false, 'Mốc sớm nhất cho công đoạn Đóng gói.'],
    ['Ngày được phép cân', false, 'Mặc định theo ngày có đủ NL.'],
    ['Ngày hết hạn nguyên liệu / bao bì', false, 'Pha chế phải bắt đầu trước HH NL chính, Đóng gói trước HH BB. Sắp lịch tự động tự chen lô sắp trễ lên trước.'],
    ['Pha chế / THT / Định Hình / Bao Phim trước ngày', false, 'Hạn của từng công đoạn, nếu có.'],
    ['Ghi Chú', false, ''],
]])

<h3>Bảng lô</h3>
<p>
    Cột <b>Tình Trạng</b> lọc được theo Hủy / Chưa làm / Đã Cân / Đã Pha chế / Đã THT / Đã định hình / Đã Bao phim /
    <b>Đã ĐGSC</b> / <b>Đã ĐGTC</b> (hoàn tất đóng gói) / <b>Hoàn Tất (BTP)</b> (lô chỉ làm tới bán thành phẩm đã xong hết).
    Ô <b>Ưu Tiên/KH</b> sửa trực tiếp (số nguyên dương) - đây là thứ tự ưu tiên khi sắp lịch nhóm thương mại.
    Cột <b>Phân loại lô</b> gộp 3 ô tích: <b>Thẩm định</b> (chỉ xem, kèm số thứ tự lô thẩm định - sửa trong hộp thoại Cập nhật),
    <b>Phát sinh</b> (lô phát sinh so với kế hoạch dự kiến) và <b>Thu hồi</b> (lô thu hồi dư phẩm; hiện badge <b>Thu hồi dư phẩm</b> ở Lịch Sản Xuất (nhãn treo trên Gantt), Thực Thi Sản Xuất, Theo dõi hồ sơ KCS, Lịch sử...). Hai ô Phát sinh / Thu hồi lưu ngay khi bấm
    (ghi vào lịch sử lô) và chỉ cập nhật trên bảng sau khi đã tạo lô, không có trong hộp thoại Thêm mới / Cập nhật.
    Badge <b>TĐNL</b> (thẩm định nguyên liệu) hiện bên dưới các ô tích.
    Nút <span class="btn btn-sm btn-info ug-ui"><i class="fas fa-eye"></i></span> ở cột <b>Cập Nhật/Vô Hiệu</b> mở hộp thoại
    thông tin lô (ngày ràng buộc, mức ưu tiên, lô thẩm định, công thức NL/BB đã chọn) ở chế độ <b>chỉ xem</b> - không sửa
    và không có nút Lưu, dùng được cả khi không có quyền sửa hay KH đã gửi.
    Nút <span class="btn btn-sm btn-info ug-ui"><i class="fas fa-history"></i></span> xem lịch sử thay đổi của lô. Sửa
    <b>Số lô thực tế</b> (ở đây hoặc ở <a href="#phan-hoi-khsx">Phản Hồi KHSX</a>) cũng ghi một phiên bản lịch sử với lý do
    <i>Cập nhật nhanh: Số lô thực tế (cũ -&gt; mới)</i>, thêm <i>- Phản hồi KHSX</i> nếu sửa ở trang phản hồi; cột Số Lô Thực
    Tế của các phiên bản trước 15/12/2026 để trống.
</p>
