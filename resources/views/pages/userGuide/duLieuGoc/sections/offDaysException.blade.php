<p>
    Ngày nghỉ công ty lấy tự động từ eO2 (xem <a href="#ngay-nghi">Ngày Nghỉ Công Ty</a>) và giống nhau ở mọi phân xưởng. Màn hình
    này đánh dấu những ngày nghỉ đó mà <b>một phân xưởng vẫn đi làm</b> (làm bù, tăng ca): lịch sản xuất của phân xưởng đó coi
    ngày ấy là ngày làm việc.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/duLieuGoc/ngay-lam-viec-ngoai-le.png', 'caption' => 'Màn hình Dữ Liệu Gốc › Ngày Làm Việc Ngoại Lệ'])

<h3>Đọc bảng</h3>
<ul>
    <li>Mỗi dòng là một <b>ngày nghỉ công ty</b>: thứ, ngày và <b>Lý do (eO2)</b>. Mặc định hiện từ đầu tháng này trở đi.</li>
    <li>Mỗi cột <b>… đi làm</b> là một phân xưởng: <b>PXV1</b>, <b>PXV2</b>, <b>PXVH</b>, <b>PXN</b>, <b>PXDN</b>. Cột của phân xưởng
        đang chọn tô nền vàng nhạt.</li>
    <li>Ô có tick (nền <span class="ug-swatch" style="background:#d4edda"></span> xanh lá) = phân xưởng đó đi làm ngày hôm đó; lý do
        ghi ngay dưới ô tick. Di chuột lên ô để xem người cập nhật và thời gian.</li>
    <li>Ngày đã qua chữ màu xám.</li>
</ul>
@include('pages.userGuide.shared.fields', ['fields' => [
    ['Hiện ngày đã qua', false, 'Tick để xem thêm các ngày nghỉ đã qua, tính từ đầu năm trước.'],
    ['Ẩn Chủ nhật (trừ ngày đã có phân xưởng đi làm)', false, 'Mặc định tick: ẩn các Chủ nhật. Chủ nhật đã có phân xưởng đi làm vẫn hiện.'],
]])

<h3>Đánh dấu phân xưởng đi làm</h3>
<ol class="ug-steps">
    <li>Tìm dòng ngày nghỉ, tick ô ở cột phân xưởng.</li>
    <li>Hộp thoại <i>"PXV1 đi làm ngày 19/12/2026?"</i> hỏi <b>Lý do</b> (không bắt buộc, vd <i>Làm bù, tăng ca…</i>). Bấm
        <b>Lưu</b>: ô chuyển nền xanh lá. Bấm <b>Hủy</b> thì ô bỏ tick, không lưu gì.</li>
    <li>Muốn bỏ: bỏ tick ô đó, lưu ngay không hỏi lại.</li>
</ol>
<p>
    Người lập lịch có quyền này cũng đánh dấu được ngay trong hộp thoại <b>Sắp Lịch Tự Động</b>, nút <b>… đi làm (lưu)</b> (xem
    <a href="{{ route('pages.userGuide.show', 'schedual') }}#hop-thoai-sap-lich">Hộp thoại sắp lịch</a>). Hai nơi lưu chung một
    dữ liệu.
</p>

<h3>Ngày đi làm được dùng ở đâu</h3>
<ul>
    <li><b>Lịch Sản Xuất</b> của phân xưởng: ngày đó không tô nền ngày nghỉ mà tô nền xanh lá, nhãn ngày màu xanh (di chuột
        xem lý do).</li>
    <li><b>Sắp Lịch Tự Động</b>: ô <i>Ngày không sắp lịch</i> không chọn sẵn ngày đó, lô được xếp vào.</li>
    <li><b>Kéo thả</b>, <b>tịnh tuyến lịch</b>, <b>Gợi ý lịch cân</b> và <b>Gợi ý ĐGTC Offline</b> đều xếp được lô vào ngày đó.</li>
    <li>Các phần khác vẫn theo lịch nghỉ công ty: ngày nhận hàng kho, hồ sơ KCS, báo cáo.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-sync-alt"></i>
    <div>Lịch Sản Xuất đang mở không tự đổi: bấm <span class="ug-key">F5</span> mở lại trang để thấy ngày đi làm mới.
        Chỉ đánh dấu được ngày đang là ngày nghỉ công ty; ngày eO2 bỏ nghỉ thì tự biến mất khỏi bảng.</div>
</div>

<p>Tài khoản không có quyền cập nhật vẫn xem được bảng: ô đi làm hiện dấu <i class="fas fa-check text-success"></i> thay cho ô tick.</p>
