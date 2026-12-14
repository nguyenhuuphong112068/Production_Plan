<p>
    Danh sách phòng sản xuất chia theo <b>phân xưởng</b> (hàng thẻ trên cùng) rồi theo <b>công đoạn</b> (mỗi công đoạn một khối có
    màu riêng). Mỗi phòng là một dòng trên biểu đồ Lịch Sản Xuất; phòng chỉ được xếp lô khi có định mức cho sản phẩm (xem Định Mức ›
    Sản Xuất).
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/duLieuGoc/phong-san-xuat.png', 'caption' => 'Màn hình Dữ Liệu Gốc › Phòng Sản Xuất'])

<h3>Bố cục màn hình</h3>
<ul>
    <li><b>Thẻ phân xưởng</b> (PXV1, PXV2, PXVH, PXTN, PXDN): con số là số phòng đang hoạt động. Bấm thẻ = <b>đổi phân xưởng đang
        chọn</b> (giống chọn phân xưởng ở đầu menu trái), các màn hình khác cũng chuyển theo.</li>
    <li><b>Dải công đoạn</b>: tên công đoạn và số phòng hoạt động; bấm để nhảy tới khối đó.</li>
    <li><b>Khối công đoạn</b> xếp theo dòng chảy sản xuất: Cân → Cân Khác → Pha Chế → Trộn Hoàn Tất → Định Hình → Bao Phim → ĐGSC →
        ĐGTC → Bảo Trì - Hiệu Chuẩn → Sự Kiện Khác. Đầu khối ghi mã công đoạn, tổ quản lý, số phòng hoạt động / ngưng. Bấm đầu khối để
        thu gọn / mở (trình duyệt nhớ lựa chọn); nút <b>Thu gọn tất cả</b> / <b>Mở tất cả</b> trên thanh công cụ.</li>
    <li>Cột riêng theo công đoạn: <b>Loại Máy ĐH</b> (Định Hình), <b>Loại Máy Ép Vỉ</b> và <b>Chuyển sang ĐGTC</b> (ĐGSC),
        <b>Nhận từ ĐGSC</b> (ĐGTC).</li>
    <li>Nhãn <span class="badge badge-primary">Gói đầu 2 lô</span> / <b>Gói đầu ∞</b> cạnh tên phòng: phòng giữ được nhiều lô cùng
        lúc (ô Số lô giữ phòng cùng lúc). Phòng ngưng hoạt động có mã gạch ngang màu đỏ và nhãn <b>Ngưng</b>; tick <b>Ẩn phòng ngưng
        hoạt động</b> để ẩn.</li>
    <li>Ô <b>Tìm</b> lọc theo mã, tên phòng, thiết bị, tổ, loại máy và mã phòng liên kết ĐGSC ↔ ĐGTC; khối không còn phòng khớp sẽ ẩn.</li>
    <li>Nút <span class="btn btn-sm btn-outline-success ug-ui"><i class="fas fa-plus"></i></span> ở đầu khối: thêm phòng với
        <b>Công Đoạn</b> và <b>Tổ Quản Lý</b> chọn sẵn theo khối. Nút <b>Thêm phòng</b> trên thanh công cụ mở hộp thoại trống.</li>
    <li>Cột <b>Người Cập Nhật</b>: người sửa gần nhất và ngày sửa (chưa sửa lần nào thì ngày tạo; phòng tạo tự động không có ngày).</li>
</ul>

<h3>Các ô nhập</h3>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/duLieuGoc/phong-san-xuat-form.png', 'caption' => 'Hộp thoại thêm mới - Phòng Sản Xuất'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Mã Phòng', true, 'Mã phòng, không trùng. <b>Không sửa được</b> sau khi tạo.'],
    ['Tên Phòng', true, 'Không trùng. Không sửa được sau khi tạo.'],
    ['Tên Thiết Bị Chính', true, 'Thiết bị chính của phòng.'],
    ['Công Suất Máy', true, 'Công suất theo đơn vị / giờ, dùng cho báo cáo năng suất.'],
    ['Công Đoạn', true, 'Công đoạn phòng chạy (Cân, Pha chế, Trộn hoàn tất, Định hình, Bao phim, Đóng gói...). Không sửa được sau khi tạo.'],
    ['Loại Máy Ép Vỉ / Loại Máy Định Hình', false, 'Chỉ hiện với phòng <b>Đóng gói</b> (Loại Máy Ép Vỉ) và phòng <b>Định hình</b> (Loại Máy Định Hình); danh sách lấy từ <a href="#loai-may-ep-vi">Nhóm Máy</a>, chỉ các loại máy cùng công đoạn với phòng. Dùng để chọn khuôn lắp được cho máy khi phân bổ khuôn. Ô này <b>sửa được</b> sau khi tạo.'],
    ['Số lô giữ phòng cùng lúc (gói đầu)', false, 'Chỉ có trong cửa sổ <b>Sửa</b>. <b>1 lô</b> = bình thường; <b>2 lô</b> = phòng đôi gói đầu (vd S3, S7+S8, S10+S11); <b>Không giới hạn</b> = nhận lô gói đầu bao nhiêu lô cũng được (vd phòng cân LT2). Ở trang Thực Thi Sản Xuất, phòng đang Bận vẫn <b>Nhận lô gói đầu</b> được lô cùng mã BTP hoặc tên sản phẩm trùng 7 ký tự đầu (vd Optifen® 400 / Optifen® 600), mỗi lượt nhận Trả phòng riêng.'],
    ['Tổ Quản Lý', true, 'Tổ phụ trách phòng (danh sách ở <a href="#to-quan-ly">Tổ Quản Lý</a>). Không sửa được sau khi tạo.'],
]])

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Phòng <b>Định hình</b> có chọn loại máy thì lô Định hình xếp vào phòng đó được <b>kiểm soát trùng khuôn</b> (phải có khuôn
        rảnh, báo Thiếu / Trùng / Sai Khuôn trên lịch). Để trống thì phòng không kiểm soát khuôn. Cột <b>Loại Máy (ĐH / Ép Vỉ)</b>
        trên khối Định Hình hiện loại máy đã chọn.</div>
</div>

<h3>Liên kết ĐGSC → ĐGTC</h3>
<p>
    Liên kết cho biết phòng Đóng gói sơ cấp (ĐGSC, ví dụ S48A ép vỉ 1) chuyển hàng sang khu Đóng gói thứ cấp (ĐGTC, ví dụ SP1-KV1
    Khu Vực 1) nào. Khối <b>ĐGSC</b>, cột <b>Chuyển sang ĐGTC</b>: mã các khu ĐGTC đã liên kết (nhãn xanh lá) và nút
    <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-link"></i></span>. Khối <b>ĐGTC</b>, cột <b>Nhận từ ĐGSC</b>:
    mã các phòng ĐGSC chuyển hàng tới (nhãn xanh dương).
</p>
<ol>
    <li>Bấm <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-link"></i></span> trên dòng phòng ĐGSC.</li>
    <li>Tick các khu ĐGTC nhận hàng từ phòng đó. Một phòng đi được nhiều khu (vd S64 → Khu Vực 15 và 16), một khu nhận được từ
        nhiều phòng. Bỏ tick hết là xoá liên kết của phòng.</li>
    <li>Chọn <b>Hình thức chuyển sang ĐGTC</b>:
        <ul>
            <li><b>Online</b> (mặc định): ĐGSC và ĐGTC chạy song song. Trên Lịch Sản Xuất, thả / kéo / sửa lịch ĐGSC ở phòng này
                thì ĐGTC của lô tự xếp <b>cùng giờ</b> (bắt đầu và kết thúc) vào khu liên kết (khu lô đang ở, rồi khu còn trống);
                khu bận hoặc phòng chưa liên kết khu nào thì hiện hộp cảnh báo <b>ĐGTC Online</b>. Kéo riêng ĐGTC không đổi ĐGSC.</li>
            <li><b>Offline</b>: ĐGSC chạy xong mới chuyển ra khu ĐGTC đóng, ĐGTC bắt đầu sau khi ĐGSC kết thúc. ĐGTC <b>không đi theo</b>
                ĐGSC, người lập lịch thả riêng; <b>Sắp lịch tự động không xếp ĐGTC Offline</b>.</li>
        </ul>
        Cột <b>Chuyển sang ĐGTC</b> hiện nhãn <span class="badge badge-warning">Online</span> / <span class="badge badge-secondary">Offline</span> trước mã các khu.</li>
    <li>Bấm <b>Lưu</b>.</li>
</ol>
<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Cần quyền <b>Cập nhật</b> phòng sản xuất. Chỉ liệt kê khu có Công Đoạn = <b>ĐGTC</b> đang hoạt động của phân xưởng đang
        chọn; phòng đã vô hiệu không có nút <i class="fas fa-link"></i>. Sắp lịch tự động và xếp tay trên Lịch Sản Xuất dùng
        liên kết và hình thức này để chọn khu ĐGTC và giờ bắt đầu ĐGTC (xem Hướng dẫn Lịch Sản Xuất › Cách Chọn Phòng &amp; Giờ
        Bắt Đầu).</div>
</div>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Phòng mới tạo thuộc phân xưởng đang chọn (thẻ phân xưởng đang tô xanh). Khai sai Mã / Tên / Công đoạn / Tổ thì không sửa được: vô hiệu phòng đó và
        tạo phòng mới. Phòng đã vô hiệu không còn hiện trên lịch và danh sách chọn phòng.</div>
</div>
