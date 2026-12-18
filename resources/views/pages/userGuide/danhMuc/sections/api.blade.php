<p>
    Danh sách mã <b>API</b> (hoạt chất, mã nguyên liệu loại <b>RA</b> trên MMS) đang dùng trong công thức BTP, để khai báo
    <b>nhóm phân loại</b> cho từng mã. <b>Phân loại sản phẩm</b> của BTP / TP không khai báo tay mà phần mềm tự tính từ nhóm
    của các API trong công thức (xem <a href="#api-phan-loai-san-pham">cách tính</a>).
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/api.png', 'caption' => 'Màn hình Danh Mục › API (Hoạt Chất)'])

<h3>Dữ liệu lấy từ MMS</h3>
<ul>
    <li>Mỗi dòng là <b>một mã API</b> của MMS. Chỉ hiện mã đang <b>hiệu lực, đã duyệt</b> trên MMS và <b>có trong công thức
        BTP</b> (công thức hiện hành trên MMS; mã chưa có công thức MMS thì theo công thức giả định của danh mục BTP).</li>
    <li>Phần mềm tự đồng bộ mã API và công thức từ MMS <b>mỗi giờ</b>. Cần ngay thì bấm
        <button type="button" class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-sync-alt"></i> Đồng bộ MMS</button>;
        di chuột lên nút để xem lần đồng bộ cuối (giờ, người chạy, số mã mới / mã đổi / công thức đổi). Lần cuối bị lỗi thì
        cạnh nút có dấu <i class="fas fa-exclamation-triangle text-danger"></i>.</li>
    <li>Đồng bộ thấy mã API <b>chưa phân loại</b> vừa có trong công thức BTP thì gửi <b>thông báo</b> (chuông) cho người có
        quyền khai báo, bấm vào mở danh sách lọc <i>Chưa phân loại</i>.</li>
</ul>

<h3>Các cột</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 180px">Cột</th><th>Nội dung</th></tr></thead>
        <tbody>
            <tr><td>☐ (ô chọn)</td><td>Chỉ người có quyền khai báo thấy. Tick nhiều dòng (ô ở đầu cột chọn mọi mã đang lọc) để
                <a href="#api-khai-bao">khai báo nhóm một lần</a>.</td></tr>
            <tr><td>Mã API</td><td>Mã nguyên liệu trên MMS.</td></tr>
            <tr><td>Tên API</td><td>Tên trên MMS đã <b>bỏ phần nhà sản xuất</b> (di chuột xem tên MMS đầy đủ); dưới tên là ĐVT và
                ghi chú. Mã chưa phân loại mà các mã <b>cùng hoạt chất</b> đã khai báo thì có dòng gợi ý, vd <i>Mã cùng hoạt chất:
                N4 (2 mã)</i>: bấm để mở khai báo với đúng nhóm đó. Nhãn <span class="text-danger">⚠ Nhóm khai báo không hợp lệ -
                khai báo lại</span>: mã khai báo trước khi có quy tắc nhóm hiện tại (vd N1 + N3), cần khai báo lại.</td></tr>
            <tr><td>Nhà Sản Xuất</td><td>Nhà sản xuất của mã theo MMS.</td></tr>
            <tr><td>Phân Loại (N1 … N5)</td><td>5 cột nhỏ, mỗi cột một nhóm: <b>N1</b> PDE ≤ 1 · <b>N2</b> Kháng sinh ·
                <b>N3</b> 1 &lt; PDE ≤ 10 · <b>N4</b> Normal · <b>N5</b> Oncology + Hormone. Mã thuộc nhóm nào thì cột đó có dấu
                <i class="fas fa-check-circle"></i>. Dòng chưa phân loại tô nền vàng nhạt ở 5 cột này.</td></tr>
            <tr><td>BTP Sử Dụng</td><td>Mã + tên sản phẩm của tối đa 3 BTP dùng mã này (BTP vô hiệu bị gạch ngang). Bấm mã BTP
                để lọc các API của BTP đó. Link <i>+ n BTP khác · chi tiết</i> / <i>Chi tiết công thức</i> mở bảng đầy đủ: mã BTP,
                tên sản phẩm, phân xưởng, Version công thức, công đoạn, lượng, phân loại sản phẩm, trạng thái.</td></tr>
            <tr><td>Người Khai Báo</td><td>Người và thời gian khai báo nhóm gần nhất.</td></tr>
            <tr><td>Khai Báo</td><td>Nút <button type="button" class="btn btn-sm btn-warning ug-ui"><i class="fas fa-edit"></i></button>
                mở hộp thoại khai báo (mờ nếu không có quyền).</td></tr>
            <tr><td>Lịch Sử</td><td>Nút <button type="button" class="btn btn-sm btn-info ug-ui"><i class="fas fa-history"></i></button>,
                số đỏ ở góc = số lần thay đổi. Gồm các lần khai báo nhóm (nhóm cũ, nhóm mới, ghi chú, lý do) và thay đổi của mã
                trên MMS.</td></tr>
        </tbody>
    </table>
</div>

<h3>Lọc</h3>
@include('pages.userGuide.shared.fields', ['fields' => [
    ['Nhóm', false, '<i>Tất cả</i>, <i>Chưa phân loại</i>, hoặc một nhóm (N1 … N5). Chọn là lọc ngay.'],
    ['Mã BTP', false, 'Nhập mã BTP (vd <i>IS000000461</i>) rồi bấm <b>Lọc</b>: chỉ hiện các API trong công thức của BTP đó. Phía trên bảng ghi công thức đang dùng (MMS Ver. … hoặc công thức giả định), <b>phân loại sản phẩm</b>, số API chưa phân loại và các mã bị bỏ qua (<i>Không tính n mã API không hiệu lực / chưa duyệt trên MMS</i>). Bấm <b>Bỏ lọc</b> để xem lại tất cả.'],
    ['Tìm kiếm', false, 'Ô tìm của bảng, tìm được cả mã / tên BTP không hiện trong ô (nằm sau link chi tiết).'],
]])

<h3 id="api-khai-bao">Khai báo nhóm</h3>
<ol class="ug-steps">
    <li>Một mã: bấm nút <b>Khai Báo</b> của dòng. Nhiều mã: tick các dòng rồi bấm
        <button type="button" class="btn btn-sm btn-success ug-ui"><i class="fas fa-tags"></i> Khai báo nhóm (n mã)</button>
        (cạnh nút Đồng bộ MMS).</li>
    <li>Hộp thoại <b>Khai báo nhóm API</b> liệt kê mã, tên, nhà sản xuất và nhóm hiện tại. Chọn <b>Nhóm</b> (xem quy tắc dưới);
        để trống = <i>Chưa phân loại</i>.</li>
    <li>Khai báo 1 mã mà còn mã khác <b>cùng hoạt chất</b> (khác nhà sản xuất) thì có ô <b>Áp dụng cho cả n mã khác cùng hoạt
        chất</b>, kèm danh sách các mã đó và nhóm hiện tại. Ô tự tick khi các mã kia đều chưa phân loại; mã kia đã khai báo thì
        ô để trống để không ghi đè, muốn áp thì tự tick.</li>
    <li><b>Ghi chú</b> (chỉ khi khai báo 1 mã, tối đa 500 ký tự), vd nguồn số liệu PDE.</li>
    <li><b>Lý do thay đổi</b>: <b>bắt buộc</b> khi đổi nhóm của mã đã khai báo trước đó.</li>
    <li>Bấm <b>Lưu</b>. Phân loại của mọi BTP / TP dùng các mã này cập nhật ngay.</li>
</ol>

<div class="ug-callout is-warn">
    <i class="fas fa-tags"></i>
    <div>
        <b>Nhóm được chọn cho 1 mã API:</b> chỉ một trong các bộ <b>N1</b>, <b>N2</b>, <b>N3</b>, <b>N4</b>, <b>N5</b>,
        <b>N1 + N2</b> hoặc <b>N2 + N3</b>. N4 Normal và N5 Oncology + Hormone chỉ chọn <b>một mình</b>; N1 và N3 không đi cùng
        nhau. Chọn một nhóm xung đột thì hộp thoại tự bỏ các nhóm kia; gửi bộ không hợp lệ thì phần mềm từ chối.
    </div>
</div>

<h3 id="api-phan-loai-san-pham">Phân loại sản phẩm được tính thế nào</h3>
<ul>
    <li>Lấy các API trong công thức hiện hành của BTP trên MMS (bản duyệt mới nhất); BTP chưa có công thức MMS thì lấy công thức
        giả định. TP lấy theo BTP của nó.</li>
    <li>Phân loại sản phẩm = <b>hợp</b> nhóm của mọi API, rồi:
        <ul>
            <li>bỏ <b>N4 Normal</b> khi có nhóm khác (chỉ là Normal khi mọi API đều Normal);</li>
            <li>bỏ <b>N3</b> (1 &lt; PDE ≤ 10) khi có <b>N1</b> hoặc <b>N2</b>.</li>
        </ul>
    </li>
    <li>Mã API <b>không hiệu lực / chưa duyệt</b> trên MMS không được tính.</li>
</ul>
<div class="ug-example">
    <b>Ví dụ</b> API A thuộc N2 + N3, API B thuộc N3 → sản phẩm <b>N2</b>. API A thuộc N3, API B thuộc N4 → sản phẩm <b>N3</b>.
    API A thuộc N2, API B thuộc N5 → sản phẩm <b>N2, N5</b>.
</div>
<p>
    Kết quả hiện ở cột <b>API</b> của <a href="#ban-thanh-pham">Danh mục BTP</a> và cột <b>Phân Loại Sản Phẩm</b> của
    <a href="#thanh-pham">Danh mục TP</a>. Còn API chưa phân loại thì phân loại sản phẩm chưa đủ: hai danh mục ghi
    <i>⚠ n API chưa phân loại</i>.
</p>

<p>Tài khoản không có quyền khai báo vẫn xem được bảng, bộ lọc, BTP sử dụng và lịch sử; không thấy ô chọn, nút Đồng bộ MMS,
    Khai báo nhóm.</p>
