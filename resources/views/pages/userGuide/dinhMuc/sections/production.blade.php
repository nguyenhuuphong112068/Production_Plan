<p>
    Khai báo phòng và thời gian cho từng mã ở từng công đoạn. Chọn công đoạn ở ô lọc đầu trang (<b>Cân NL, Pha Chế, Trộn Hoàn
    Tất, Định Hình, Bao Phim, Đóng Gói Sơ Cấp (ĐGSC), Đóng Gói Thứ Cấp (ĐGTC)</b>): bảng liệt kê các mã có công đoạn đó (theo
    danh mục BTP / TP) của phân xưởng đang chọn. Mã chưa có định mức hiện nút thêm ở cột <b>Thêm</b>.
</p>
<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div><b>Định mức ĐGTC</b> lập riêng cho từng khu ĐGTC. Định mức ĐGSC của phòng đã liên kết khu ĐGTC (nút 🔗 ở Dữ Liệu Gốc ›
        Phòng Sản Xuất) kéo theo định mức ĐGTC ở các khu đó, tuỳ hình thức chuyển của phòng:
        <ul class="mb-1">
            <li><b>Phòng Online</b>: mỗi lần thêm hoặc sửa định mức ĐGSC (nút Sửa, sửa nhanh ô thời gian / số lô chiến dịch / hệ số
                chiến dịch, tick Khử ẩm EV), định mức ĐGTC của mã đó ở các khu liên kết được <b>tạo mới hoặc cập nhật y hệt</b>
                (ghi chú không chép; lịch sử định mức ĐGTC lưu bản cũ). Thông báo sau khi lưu có thêm
                <i>Đã cập nhật n, tạo mới m định mức ĐGTC theo ĐGSC Online</i> (sửa nhanh: <i>(ĐGTC: cập nhật n, tạo mới m)</i>).</li>
            <li><b>Phòng Offline</b>: định mức ĐGSC <b>không ảnh hưởng</b> ĐGTC (thêm hay sửa đều không tạo, không đổi định mức
                ĐGTC) – định mức ĐGTC của khu liên kết thêm riêng ở công đoạn ĐGTC.</li>
        </ul>
        Một khu ĐGTC nhận từ nhiều phòng ĐGSC thì chỉ các phòng Online cập nhật định mức của khu; nhiều phòng Online cùng mã thì lần
        sửa sau cùng được giữ. Mã chỉ làm ĐGTC thì thêm định mức thẳng ở công đoạn ĐGTC.</div>
</div>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/dinhMuc/dinh-muc-san-xuat.png', 'caption' => 'Màn hình Định Mức › Sản Xuất, công đoạn Đóng Gói Thứ Cấp: nút Xuất Excel và ô Hiện cả định mức theo ĐGSC Online'])

<h3>Định mức ĐGTC theo ĐGSC Online</h3>
<ul>
    <li>Chọn công đoạn <b>Đóng Gói Thứ Cấp (ĐGTC)</b>: mặc định <b>ẩn</b> các dòng định mức ĐGTC đi theo ĐGSC Online. Tick ô
        <b>Hiện cả định mức theo ĐGSC Online (n)</b> dưới ô chọn công đoạn để hiện.</li>
    <li>Dòng theo ĐGSC Online có nền xám và nhãn <b>Theo ĐGSC Online: S48A</b> (phòng ĐGSC nguồn); các ô thời gian, Khử ẩm, nút
        Thêm, Vô hiệu bị khoá - muốn sửa thì sửa định mức ĐGSC của phòng đó. Nút <b>Lịch sử</b> vẫn xem được.</li>
    <li>Hộp thoại Thêm định mức ĐGTC: khu đang nhận định mức theo ĐGSC Online của sản phẩm bị khoá, ghi <i>(theo ĐGSC Online
        …)</i> cạnh tên khu. Khu nhận cả phòng Online lẫn Offline (vd SP2-KV15, SP2-KV16) cũng khoá theo Online.</li>
</ul>

<h3>Xuất Excel</h3>
<p>
    Nút <button type="button" class="btn btn-sm btn-success ug-ui"><i class="fas fa-file-excel"></i> Xuất Excel</button> cạnh ô
    chọn công đoạn, ai xem được trang đều dùng được:
</p>
<ul>
    <li>Bấm nút: xuất <b>công đoạn đang xem</b> đúng như lưới (ở ĐGTC theo ô <i>Hiện cả định mức theo ĐGSC Online</i>). Ô
        <i>Tìm kiếm</i> của lưới không áp vào file.</li>
    <li>Mũi tên <b>▾</b> › <b>Tất cả công đoạn (mỗi công đoạn 1 sheet)</b>: mỗi công đoạn một sheet; sheet ĐGTC có cả dòng theo
        ĐGSC Online, thêm cột <i>Theo ĐGSC Online</i>.</li>
    <li>File có các cột như lưới (bỏ các nút bấm), Cỡ lô tách cột ĐVT, cột <b>Trạng Thái</b>: <i>Đang dùng</i>, <i>Vô hiệu</i>
        (chữ đỏ), <i>Thiếu định mức</i> (nền cam). Có sẵn bộ lọc và cố định dòng tiêu đề; thời gian giữ dạng HH:mm.</li>
</ul>

<h3>Các ô nhập (thêm định mức)</h3>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/dinhMuc/dinh-muc-san-xuat-form.png', 'caption' => 'Hộp thoại thêm mới - Định Mức Sản Xuất'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Tên Sản Phẩm / Mã Sản Phẩm', true, 'Điền sẵn theo dòng đã bấm.'],
    ['Phòng Sản Xuất', true, 'Chọn <b>một hoặc nhiều</b> phòng của công đoạn. Mỗi phòng thành một dòng định mức; Sắp lịch tự động chỉ xếp lô vào các phòng này.'],
    ['Thời Gian Chuẩn Bị', true, 'Dạng <b>HH:mm</b>, phút là 00, 15, 30 hoặc 45. Chỉ cộng cho lô đầu của chiến dịch.'],
    ['Thời Gian Sản Xuất', true, 'HH:mm. Thời gian chạy một lô.'],
    ['Vệ Sinh Cấp I', true, 'HH:mm. Vệ sinh giữa các lô trong cùng chiến dịch.'],
    ['Vệ Sinh Cấp II', true, 'HH:mm. Vệ sinh khi hết chiến dịch hoặc đổi sản phẩm.'],
    ['Số lô chiến dịch tối đa', true, 'Số nguyên dương: tối đa bao nhiêu lô cùng sản phẩm được gom thành một chiến dịch.'],
    ['Hệ Số chiến Dịch', false, 'Số thập phân 1 chữ số lẻ: hệ số tăng thời gian khi chạy chiến dịch.'],
    ['Ghi Chú', false, ''],
]])

<h3>Cân NL / Pha Chế / Trộn Hoàn Tất nhiều lần</h3>
<p>
    Mã BTP khai Cân Nguyên Liệu nhiều lần (danh mục BTP, tick <b>Cân nhiều lần</b> và nhập tỷ lệ như <b>1:1</b>, <b>3:1</b>) có
    <b>một dòng cho mỗi lần cân</b> ở công đoạn Cân NL, ghi rõ <span class="badge badge-info">Lần 2: Cân NL PC2</span> dưới tên
    sản phẩm. Bấm nút thêm trên đúng dòng của lần cân để khai định mức cho lần đó: mỗi lần cân có phòng, thời gian chuẩn bị,
    sản xuất, vệ sinh, số lô / hệ số chiến dịch riêng. Lần cân chưa có định mức thì lịch cân của lần đó báo <b>Thiếu Định Mức</b>
    khi sắp lịch, kể cả khi lần 1 đã có.
</p>
<p>
    Tương tự, BTP tick <b>PC nhiều lần</b> / <b>THT nhiều lần</b> có một dòng cho mỗi lần (2 – 5 lần) ở công đoạn Pha Chế / Trộn
    Hoàn Tất (ví dụ <span class="badge badge-info">Lần 2: PC2</span>, <span class="badge badge-info">Lần 2: Cán ép</span>); mỗi lần
    khai định mức riêng như trên.
</p>
<ul>
    <li><b>Lần tách chọn được phòng của công đoạn kia</b>: định mức của một lần Pha Chế / Trộn Hoàn Tất tách được chọn cả phòng
        Trộn Hoàn Tất / Pha Chế; ô Phòng Sản Xuất ghi thêm <i>(phòng Pha Chế – chỉ cho lần tách)</i> hoặc <i>(phòng Trộn Hoàn Tất –
        chỉ cho lần tách)</i>. Ví dụ THT2 <i>Cán ép</i> chạy ở phòng Pha Chế S1.</li>
    <li>Dòng BTP <b>không tách</b> thì các phòng này bị khoá; lưu vẫn chọn thì bị chặn với thông báo <i>Phòng của công đoạn khác
        chỉ chọn được cho các lần tách (BTP khai PC / THT nhiều lần)</i>.</li>
    <li>Khai định mức nhanh ở ô <b>Thiếu Định Mức</b> trên danh sách KHSX của Lịch Sản Xuất cũng theo cùng quy tắc.</li>
</ul>

<h3>Sửa nhanh trên bảng</h3>
<ul>
    <li>Các ô thời gian (Chuẩn Bị, Sản Xuất, Vệ Sinh Cấp I, II), Số Lô CĐ, Hệ Số CD sửa trực tiếp trên dòng; sai định dạng
        thì báo "Lỗi định dạng!".</li>
    <li><b>Bồn LP</b>, <b>Khử Ẩm EV</b>: đánh dấu lô của mã này cần bồn LP / cần khử ẩm. Sắp lịch tự động xét các yêu cầu này
        khi tìm khoảng trống cho lô.</li>
    <li>Nút <span class="btn btn-sm btn-danger ug-ui"><i class="fas fa-lock"></i></span> vô hiệu một dòng định mức (phòng đó
        không còn được dùng cho mã này); <span class="btn btn-sm btn-info ug-ui"><i class="fas fa-history"></i></span> xem lịch sử.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Đổi định mức không tự sửa lịch đã xếp. Muốn lịch theo định mức mới thì xoá lịch các lô liên quan rồi sắp lịch lại.</div>
</div>
