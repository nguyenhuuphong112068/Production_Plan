<p>
    Danh sách mã bán thành phẩm. Các cột <b>Cân NL, Xử lý Bao Bì, Cân NL Khác, PC, THT, ĐH, BP</b> cho biết mã đi qua công đoạn
    nào và thời gian biệt trữ sau công đoạn đó. Thông tin này quyết định các công đoạn được tạo cho mỗi lô khi lập kế hoạch.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/ban-thanh-pham.png', 'caption' => 'Màn hình Danh Mục › Bán Thành Phẩm'])

<h3>Các ô nhập (Thêm Danh Mục / Cập nhật)</h3>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/ban-thanh-pham-form.png', 'caption' => 'Hộp thoại thêm mới - Danh Mục Bán Thành Phẩm'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Tên Sản Phẩm', true, 'Chọn từ Dữ Liệu Gốc › Tên Sản Phẩm.'],
    ['Mã Bán Thành Phẩm', true, 'Mã BTP theo MMS (ví dụ <i>IS...</i>). Không trùng.'],
    ['Dạng Bào Chế', true, 'Chọn từ Dữ Liệu Gốc › Dạng Bào Chế.'],
    ['Cỡ Lô Theo Khối Lượng', true, 'Cỡ lô và <b>Đơn Vị</b>.'],
    ['Cỡ Lô Theo Đơn Vị Liều', true, 'Số viên / nang của một lô.'],
    ['Đơn vị thời gian biệt trữ', false, 'Công tắc <b>Ngày / Giờ</b> phía trên bảng công đoạn, áp dụng cho mọi ô biệt trữ của mã. Cạnh mỗi ô biệt trữ có ghi đơn vị đang chọn.'],
    ['Công Đoạn Bao Gồm', false, 'Bảng 3 cột. <b>Công đoạn</b>: tick các công đoạn mã đi qua (<b>Cân Nguyên Liệu</b>, <b>Có xử lý bao bì</b> (chỉ PXTN), <b>Pha Chế</b>, <b>Trộn Hoàn Tất</b>, <b>Định Hình</b>, <b>Bao Phim</b>); dòng không tick bị làm mờ và ghi <i>Không có công đoạn</i>. <b>Số mẻ / Tỷ lệ chia</b> (Cân NL, Pha Chế, Trộn Hoàn Tất xem dòng <i>Cân / PC / THT 2 lần</i> bên dưới): <b>1</b> = không chia mẻ, <b>2</b> = chia 2 mẻ bằng nhau, <b>3:1</b> = chia 2 mẻ theo tỷ lệ khối lượng; dưới ô ghi rõ cách hiểu (vd <i>2 mẻ: 75% / 25%</i>), nhập sai (vd 0 hoặc 1:0) thì ô báo đỏ và không lưu được. <b>Biệt trữ sau công đoạn</b>: thời gian chờ sau công đoạn đó.'],
    ['Cốm sửa hạt khô', false, 'Dòng phụ dưới Pha Chế: thời gian biệt trữ riêng của cốm sửa hạt khô. Để trống nếu không có. Chỉ nhập được khi có tick Pha Chế.'],
    ['Cân 2 lần', false, 'Ô tick con dưới <b>Cân Nguyên Liệu</b> (chỉ hiện khi đã tick Cân Nguyên Liệu). Không tick: cân 1 lần, ô tỷ lệ bên cạnh khoá ở <b>1</b>. Tick: ô tỷ lệ được xoá trống và <b>bắt buộc</b> nhập tỷ lệ khối lượng 2 lần cân dạng <b>a:b</b> (<b>1:1</b>, <b>3:1</b>...); để trống, để 1 hay nhập 2 đều báo đỏ và không lưu được. Tick xong là hiện ngay khung xanh <b>Tên từng lần</b> để đặt tên riêng cho mỗi lần cân (ví dụ <i>Cân API</i>, <i>Cân Tá dược</i>), bên cạnh mỗi ô hiện % khối lượng theo tỷ lệ đã nhập; để trống thì lấy tên mặc định <i>Cân NL PC1</i>, <i>Cân NL PC2</i>. Xem mục bên dưới.'],
    ['PC 2 lần / THT 2 lần', false, 'Ô tick con dưới <b>Pha Chế</b> / <b>Trộn Hoàn Tất</b>, cách dùng giống <b>Cân 2 lần</b>: không tick thì ô tỷ lệ khoá ở <b>1</b>; tick thì <b>bắt buộc</b> nhập tỷ lệ khối lượng 2 lần dạng <b>a:b</b> (để trống, để 1 hay nhập 2 đều không lưu được) và đặt tên riêng từng lần ở khung xanh (ví dụ <i>PC hạt</i>, <i>PC ngoài hạt</i>; để trống thì lấy <i>PC1</i>, <i>PC2</i> / <i>THT1</i>, <i>THT2</i>). Tick xong hiện thêm ô <b>Các lần chạy: Song song / Nối tiếp</b> (mặc định Song song). Xem mục <i>Pha Chế / Trộn Hoàn Tất 2 lần</i> bên dưới.'],
    ['Biệt trữ tổng: từ Pha Chế đến trước ĐGSC', false, 'Dòng nền hồng cuối bảng, không bắt buộc, tính riêng với biệt trữ từng công đoạn. Mã có khai ô này được Sắp lịch tự động coi là <b>sản phẩm nhạy cảm</b> (xem hướng dẫn Lịch Sản Xuất).'],
    ['Lý Do Thay Đổi', true, 'Chỉ khi <b>Cập nhật</b>: bắt buộc, tối đa 500 ký tự. Được lưu vào lịch sử thay đổi.'],
]])

<h3>Cân Nguyên Liệu nhiều lần</h3>
<p>
    Không tick <b>Cân 2 lần</b> thì mỗi lô có một lịch Cân NL như trước. Tick <b>Cân 2 lần</b> và nhập tỷ lệ (ví dụ
    <b>3:1</b>) thì khi <b>Gửi</b> kế hoạch, mỗi lô có <b>một lịch Cân NL cho từng lần cân</b>, mang tên đã khai (ví dụ
    <i>Sản phẩm-Lô-Cân NL PC2</i>):
</p>
<ul>
    <li><b>Khối lượng</b> lý thuyết của từng lần cân chia theo tỷ lệ cỡ lô (3:1 → lần 1 = 75%, lần 2 = 25%; 1:1 = chia đôi).</li>
    <li><b>Định mức riêng</b>: mỗi lần cân khai phòng và thời gian riêng ở Định Mức › Sản Xuất › Cân NL (một dòng cho mỗi lần cân).</li>
    <li><b>Pha Chế chờ cân xong tất cả các lần.</b> Mọi lần cân đều cấp cho Pha Chế (lô không có PC thì THT); Pha Chế chia nhiều
        mẻ thì lấy <b>mẻ đầu tiên</b> làm mốc.</li>
    <li><b>Khác phòng cân thì song song, cùng phòng cân thì liên tục</b>: sắp lịch tự động (bước CNL) xếp lần 2 vào phòng khác
        thì hai lần cân chạy cùng lúc; xếp vào đúng phòng của lần 1 thì lần 2 bắt đầu <b>ngay khi lần 1 xong</b>, giữa hai lần
        chỉ vệ sinh cấp I. Không xếp liền được (phòng đã có lịch khác ngay sau lần 1) thì chọn phòng khác.</li>
    <li>Tên lần cân hiện trên lịch sản xuất, danh sách KHSX và trang định mức. <b>Đổi tên</b> sau này thì các lô đã Gửi mà chưa
        hoàn thành lần đó cũng <b>đổi tên theo</b> (lô đã xong giữ tên cũ); còn <b>đổi số lần cân</b> chỉ áp cho lô gửi sau.</li>
</ul>

<h3>Pha Chế / Trộn Hoàn Tất 2 lần</h3>
<p>
    Tick <b>PC 2 lần</b> (hoặc <b>THT 2 lần</b>) và nhập tỷ lệ thì khi <b>Gửi</b> kế hoạch, mỗi lô có <b>2 lịch Pha Chế</b>
    (hoặc 2 lịch Trộn Hoàn Tất), mang tên đã khai (ví dụ <i>Sản phẩm-Lô-PC hạt</i>, <i>Sản phẩm-Lô-THT2</i>):
</p>
<ul>
    <li><b>Khối lượng</b> lý thuyết chia theo tỷ lệ như Cân NL; <b>định mức riêng</b> từng lần ở Định Mức › Sản Xuất ›
        Pha Chế / Trộn Hoàn Tất (một dòng cho mỗi lần).</li>
    <li><b>Các lần chạy</b> (ô dưới <i>PC 2 lần</i> / <i>THT 2 lần</i>, mặc định <b>Song song</b>):
        <ul>
            <li><b>Song song</b>: các lần không chờ nhau, cùng chờ công đoạn trước (PC: mọi lần Cân NL xong; THT: mọi lần PC xong),
                có thể chạy cùng lúc ở hai phòng. Công đoạn sau chờ <b>xong mọi lần</b> (tính từ lần kết thúc muộn nhất, cộng thời
                gian biệt trữ).</li>
            <li><b>Nối tiếp</b>: lần 2 bắt đầu sau khi lần 1 xong; công đoạn sau chờ lần cuối.</li>
        </ul></li>
    <li>Danh sách BTP ghi <i>song song</i> / <i>nối tiếp</i> dưới tên các lần. Đổi ô này rồi <b>Lưu</b> thì các lô đã Gửi mà chưa
        Nhận phòng / chưa hoàn thành lần nào của công đoạn đó được <b>nối lại</b> theo cách mới (thông báo số dòng đã nối lại);
        lô đã có lịch thì sắp lại để giờ chạy theo cách nối mới.</li>
    <li>THT xếp vào phòng liên kết với phòng PC (<i>Dữ Liệu Gốc › Phòng Sản Xuất</i>, nút <i class="fas fa-link"></i>). Phòng PC
        chỉ liên kết một phòng THT thì hai lần THT song song vẫn chạy lần lượt trong phòng đó.</li>
    <li>Sắp lịch tự động gom chiến dịch riêng theo từng lần (PC1 với PC1, PC2 với PC2...). Kiểm soát tồn BTP không dời các lô
        này.</li>
    <li>Chỉ áp cho lô <b>Gửi sau khi khai</b>; lô đã gửi trước đó giữ 1 lịch PC / THT như cũ. Đổi tên từng lần thì lô đã
        gửi chưa hoàn thành cũng đổi tên theo, như Cân NL.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-sync-alt"></i>
    <div>Sửa cỡ lô của một BTP thì phần mềm <b>tự đồng bộ cỡ lô</b> sang các mã TP đang gắn với BTP đó (ghi lịch sử với lý do
        "Đồng bộ cỡ lô theo BTP ...").</div>
</div>

<h3>Công thức</h3>
<p>
    Nút ở cột <b>Công Thức</b> mở <b>Công Thức Bán Thành Phẩm</b>: danh sách nguyên liệu (mã, tên, khối lượng, đơn vị) và
    version của ấn bản hiện hành trên MMS. Rê chuột lên nút để biết đang là <i>Công thức MMS - ấn bản hiện hành</i> hay
    <i>Công thức giả định</i> (mã chưa có công thức trên MMS).
</p>

<h3>Vô hiệu</h3>
<p>Vô hiệu một mã BTP bắt buộc nhập lý do (tối đa 480 ký tự). Kích hoạt lại không cần lý do.</p>

<h3>Mã giả định cũ</h3>
<p>Phần mềm không còn tạo mã giả định mới. Các mã giả định tạo trước đây (dòng tô nổi bật) chỉ hiện với tài khoản có quyền xem
    mã giả định; nút vô hiệu trên các dòng này là <b>Hủy mã giả định</b> (bắt buộc ghi lý do).</p>
