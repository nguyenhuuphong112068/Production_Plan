<p>
    Danh sách mã thành phẩm. Mỗi mã TP gắn với một mã BTP và có thị trường, qui cách riêng. Kế hoạch sản xuất lập theo mã TP.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/thanh-pham.png', 'caption' => 'Màn hình Danh Mục › Thành Phẩm'])
<p>
    Thanh tiêu đề <i>Danh sách thành phẩm</i> ghi nhãn phân xưởng đang chọn (bảng không còn cột Phân Xưởng), số mã và số mã đang
    hiệu lực; nút <b>Thêm Danh Mục</b> ở bên phải. Các nút thao tác là ô vuông màu nhạt, số ấn bản công thức hiện ở góc nút
    <b>Công Thức</b>; cột công đoạn và cột nút không bấm sắp xếp được.
</p>
<p>
    Cột <b>Phân Loại Sản Phẩm (theo API của BTP)</b>: phân loại của mã BTP gắn với TP, tự tính theo nhóm của các API trong công
    thức BTP (xem <a href="#api-phan-loai-san-pham">cách tính</a>), kèm <i>⚠ n API chưa phân loại</i> nếu còn thiếu. Link
    <b>n API <i class="fas fa-external-link-alt"></i></b> mở <a href="#api">Danh Mục › API</a> lọc theo BTP; di chuột lên ô xem
    từng API.
</p>

<h3>Các ô nhập (Thêm Danh Mục / Cập nhật)</h3>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/thanh-pham-form.png', 'caption' => 'Bấm Thêm Danh Mục: chọn mã Bán Thành Phẩm trước, sau đó mới nhập thông tin Thành Phẩm'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Mã Bán Thành Phẩm', true, 'Bấm để mở danh sách <b>DANH MỤC BÁN THÀNH PHẨM</b> và chọn: tên sản phẩm, cỡ lô được điền theo BTP. Một cặp BTP - TP chỉ được khai một lần. BTP còn <span class="badge badge-warning">Chờ chấp nhận</span> thì không có nút chọn (xem <a href="#chap-nhan-btp">Chấp nhận danh mục</a>).'],
    ['Mã Thành Phẩm', true, 'Mã TP theo MMS (ví dụ <i>FP...</i>).'],
    ['Tên Sản Phẩm Theo BPR', true, 'Tên trên hồ sơ đóng gói.'],
    ['Cỡ Lô Theo Khối Lượng / Theo Đơn Vị Liều', true, 'Lấy theo BTP.'],
    ['Thị Trường', true, 'Chọn từ Dữ Liệu Gốc › Thị Trường.'],
    ['Qui Cách', true, 'Chọn từ Dữ Liệu Gốc › Qui Cách Sản Phẩm.'],
    ['Công Đoạn Bao Gồm: Đóng Gói Sơ Cấp (ĐGSC) / Đóng Gói Thứ Cấp (ĐGTC)', false, 'Mặc định tick cả 2. Bỏ tick ĐGSC nếu mã chỉ làm ĐGTC (không đóng gói sơ cấp). Bỏ cả 2 nếu mã không đóng gói.'],
    ['Lý Do Thay Đổi', true, 'Chỉ khi <b>Cập nhật</b>: bắt buộc, tối đa 500 ký tự.'],
]])

<h3>Công thức bao bì</h3>
<p>Nút ở cột <b>Công Thức</b> mở danh sách bao bì đóng gói (mã, tên, số lượng, đơn vị, version) của ấn bản hiện hành trên MMS.</p>
<p>Vô hiệu mã TP bắt buộc nhập lý do, như Bán Thành Phẩm. Khi chọn Mã Bán Thành Phẩm chỉ chọn được mã BTP thật; mã TP giả định
    tạo trước đây vẫn hiện (với tài khoản có quyền xem mã giả định) và được hủy bằng nút vô hiệu.</p>
