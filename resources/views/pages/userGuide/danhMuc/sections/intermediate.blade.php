<p>
    Danh sách mã bán thành phẩm của phân xưởng đang chọn. Các cột <b>Cân NL, Xử lý Bao Bì, Cân NL Khác, PC, THT, ĐH, BP</b> cho
    biết mã đi qua công đoạn nào và thời gian biệt trữ sau công đoạn đó. Thông tin này quyết định các công đoạn được tạo cho mỗi
    lô khi lập kế hoạch.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/ban-thanh-pham.png', 'caption' => 'Màn hình Danh Mục › Bán Thành Phẩm'])

<ul>
    <li><b>Thanh tiêu đề</b> <i>Danh sách bán thành phẩm</i>: nhãn phân xưởng đang chọn (bảng không còn cột Phân Xưởng), số mã,
        số mã đang hiệu lực, số mã <b>chờ chấp nhận</b>; nút <b>Thêm Danh Mục</b> ở bên phải.</li>
    <li>Cột <b>API</b>: tên các API trong công thức (tên bỏ nhà sản xuất; cùng hoạt chất khác nhà sản xuất gộp một dòng), dấu
        <span class="text-warning">⚠</span> cạnh API chưa khai báo nhóm (di chuột xem số mã chưa khai báo, vd <i>1/2 mã</i>).
        Bên dưới là <b>phân loại sản phẩm</b>: mỗi nhóm một nhãn màu (N1 … N5), kèm <i>⚠ n API chưa phân loại</i> nếu còn
        thiếu. Phân loại <b>tự tính</b> theo nhóm của các API (xem <a href="#api-phan-loai-san-pham">cách tính</a>), không hiện
        nhóm của từng API. Di chuột lên ô xem công thức đang dùng (MMS Ver. … / giả định) và danh sách mã API. Link
        <b>Khai báo nhóm <i class="fas fa-external-link-alt"></i></b> mở <a href="#api">Danh Mục › API</a> lọc theo BTP này.
        Ô có thể ghi <i>Không có API</i>, <i>Chưa có công thức</i> hoặc <i>⚠ API không hiệu lực / chưa duyệt trên MMS</i> (công
        thức chỉ gồm mã API không hiệu lực / chưa duyệt, không tính được phân loại).</li>
    <li>Cột <b>Chấp Nhận</b>: <span class="badge badge-success">Đã chấp nhận</span> kèm người và giờ chấp nhận, hoặc
        <span class="badge badge-warning">Chờ chấp nhận</span> kèm nút <b>Chấp nhận</b> (xem <a href="#chap-nhan-btp">Chấp nhận
        danh mục</a>).</li>
    <li>Ô PC / THT khai nhiều lần có nhãn số lần hoặc tỷ lệ (vd <i>3 lần</i>, <i>1:1</i>) và nhãn <i>song song</i> /
        <i>nối tiếp</i> dưới tên các lần.</li>
    <li>Các nút thao tác (Cập Nhật, Vô Hiệu, Công Thức, Lịch Sử) là ô vuông màu nhạt; số ấn bản công thức hiện ở góc nút
        <b>Công Thức</b>. Cột công đoạn và cột nút không bấm sắp xếp được.</li>
</ul>

<h3>Các ô nhập (Thêm Danh Mục / Cập nhật)</h3>
<p>Hộp thoại chia 3 khối: <b>Thông tin chung</b>, <b>Công Đoạn Bao Gồm</b> và (chỉ khi Cập nhật) <b>Lý Do Thay Đổi</b>.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/danhMuc/ban-thanh-pham-form.png', 'caption' => 'Hộp thoại thêm mới - Danh Mục Bán Thành Phẩm'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['Tên Sản Phẩm', true, 'Chọn từ Dữ Liệu Gốc › Tên Sản Phẩm.'],
    ['Mã Bán Thành Phẩm', true, 'Mã BTP theo MMS (ví dụ <i>IS...</i>). Không trùng. Khi Cập nhật chỉ xem, không sửa được.'],
    ['Dạng Bào Chế', true, 'Chọn từ Dữ Liệu Gốc › Dạng Bào Chế.'],
    ['Dược Sĩ Phụ Trách', false, 'Chọn dược sĩ phụ trách sản phẩm.'],
    ['Phân Loại Sản Phẩm', false, 'Không nhập: hộp thoại chỉ ghi <i>Tự tính theo nhóm của các API trong công thức — khai báo nhóm API ở Danh Mục › API</i> (xem <a href="#api">Danh Mục API</a>).'],
    ['Cỡ Lô Theo Khối Lượng', true, 'Ô số và ô đơn vị nằm liền nhau. Đơn vị chọn <b>Kg</b> hoặc <b>Lít</b>. Mã cũ đang lưu đơn vị khác (vd <i>Lt</i>, <i>viên</i>) vẫn giữ nguyên đơn vị đó khi mở Cập nhật.'],
    ['Cỡ Lô Theo Đơn Vị Liều', true, 'Số viên / nang của một lô và đơn vị liều (ô liền bên phải).'],
    ['Đơn vị biệt trữ', false, 'Công tắc <b>Ngày / Giờ</b> phía trên bảng công đoạn, áp dụng cho mọi ô biệt trữ của mã. Cạnh mỗi ô biệt trữ có ghi đơn vị đang chọn.'],
    ['Công Đoạn Bao Gồm', false, 'Bảng 4 cột. <b>Công đoạn</b>: tick các công đoạn mã đi qua (<b>Cân Nguyên Liệu</b>, <b>Có xử lý bao bì</b> (chỉ PXTN), <b>Pha Chế</b>, <b>Trộn Hoàn Tất</b>, <b>Định Hình</b>, <b>Bao Phim</b>); dòng không tick bị làm mờ và ghi <i>Không có công đoạn</i>. <b>Chia nhiều lần</b>: ô tick <b>Cân nhiều lần</b> / <b>PC nhiều lần</b> / <b>THT nhiều lần</b> (xem dòng dưới). <b>Số mẻ / Tỷ lệ</b>: <b>1</b> = không chia mẻ, <b>2</b> = chia 2 mẻ bằng nhau, <b>3:1</b> = chia 2 mẻ theo tỷ lệ khối lượng; dưới ô ghi rõ cách hiểu (vd <i>2 mẻ: 75% / 25%</i>), nhập sai (vd 0 hoặc 1:0) thì ô báo đỏ và không lưu được. <b>Biệt trữ sau công đoạn</b>: thời gian chờ sau công đoạn đó.'],
    ['Cốm sửa hạt khô', false, 'Dòng phụ dưới Pha Chế: thời gian biệt trữ riêng của cốm sửa hạt khô. Để trống nếu không có. Chỉ nhập được khi có tick Pha Chế.'],
    ['Cân nhiều lần', false, 'Ô tick ở cột <b>Chia nhiều lần</b> của dòng <b>Cân Nguyên Liệu</b> (chỉ hiện khi đã tick Cân Nguyên Liệu). Không tick: cân 1 lần, ô tỷ lệ khoá ở <b>1</b>. Tick: ô tỷ lệ được xoá trống và <b>bắt buộc</b> nhập tỷ lệ khối lượng của <b>2 – 5 lần</b> cân (<b>1:1</b>, <b>3:1</b>, <b>1:1:1</b>...); để trống, để 1 hay nhập một số đều báo đỏ và không lưu được. Tick xong hiện ngay khung xanh <b>Tên từng lần</b> (các ô dàn ngang, ghi chú ở dưới) để đặt tên riêng cho mỗi lần cân (ví dụ <i>Cân API</i>, <i>Cân Tá dược</i>), cạnh mỗi ô hiện % khối lượng theo tỷ lệ; để trống thì lấy tên mặc định <i>Cân NL PC1</i>, <i>Cân NL PC2</i>... Xem <a href="#ban-thanh-pham-can-nhieu-lan">bên dưới</a>.'],
    ['PC nhiều lần / THT nhiều lần', false, 'Ô tick ở cột <b>Chia nhiều lần</b> của dòng <b>Pha Chế</b> / <b>Trộn Hoàn Tất</b>. Tick xong hiện thêm lựa chọn <b>Song song</b> (mặc định) / <b>Nối tiếp</b> ngay dưới ô tick: <b>Song song</b> thì ô bên cạnh bắt buộc nhập <b>tỷ lệ khối lượng</b> (1:1, 3:1, 1:1:1); <b>Nối tiếp</b> thì ô bên cạnh nhập <b>số lần</b> (2 – 5), mỗi lần là <b>100% cỡ lô</b> (khung tên ghi 100% cạnh mỗi lần). Đổi Song song ⇄ Nối tiếp thì ô tự đổi theo, giữ số lần (vd 1:1:1 ⇄ 3). Đặt tên riêng từng lần ở khung xanh (ví dụ PC: <i>PC hạt</i>, <i>PC ngoài hạt</i>; THT: <i>Trộn đồng nhất</i>, <i>Cán ép</i>, <i>Trộn hoàn tất</i>; để trống thì lấy <i>PC1</i>, <i>PC2</i> / <i>THT1</i>, <i>THT2</i>...). Xem <a href="#ban-thanh-pham-pc-tht-nhieu-lan">bên dưới</a>.'],
    ['Biệt trữ tổng: từ Pha Chế đến trước ĐGSC', false, 'Dòng nền hồng cuối bảng, không bắt buộc, tính riêng với biệt trữ từng công đoạn. Mã có khai ô này được Sắp lịch tự động coi là <b>sản phẩm nhạy cảm</b> (xem hướng dẫn Lịch Sản Xuất).'],
    ['Lý Do Thay Đổi', true, 'Chỉ khi <b>Cập nhật</b>: khối cuối hộp thoại, bắt buộc, tối đa 500 ký tự. Được lưu vào lịch sử thay đổi và gửi kèm thông báo chờ chấp nhận.'],
]])

<h3 id="chap-nhan-btp">Chấp nhận danh mục</h3>
<p>
    Mỗi lần <b>Tạo mới</b> hoặc <b>Cập nhật</b> một mã BTP, mã chuyển sang <span class="badge badge-warning">Chờ chấp nhận</span>.
    Người lập lịch (Scheduler) <b>cùng phân xưởng</b>, có quyền chấp nhận danh mục BTP, nhận thông báo <i>Chấp nhận danh mục
    BTP</i> (kèm lý do thay đổi nếu là cập nhật).
</p>
<ol class="ug-steps">
    <li>Mở thông báo hoặc vào Danh Mục › Bán Thành Phẩm, kiểm tra nội dung mã.</li>
    <li>Bấm <button type="button" class="btn btn-sm btn-primary ug-ui"><i class="fas fa-check-double"></i> Chấp nhận</button> ở
        cột <b>Chấp Nhận</b>, xác nhận. Cột đổi thành <i>Đã chấp nhận</i> kèm tên người và giờ.</li>
</ol>
<ul>
    <li><b>Người tạo / sửa không tự chấp nhận được</b>: dòng của mình chỉ ghi <i>Chờ Scheduler khác của phân xưởng</i>.</li>
    <li>Khi còn <b>chờ chấp nhận</b>, mã BTP <b>không dùng được để</b>: tạo mã Thành Phẩm (danh sách chọn BTP hiện nhãn
        <i>Chờ chấp nhận</i> thay cho nút chọn), thêm lô vào kế hoạch (danh sách chọn TP hiện <i>Chờ chấp nhận BTP</i>), và
        <b>Gửi</b> kế hoạch có lô của BTP đó (báo <i>Chưa Gửi được: danh mục BTP ... chưa được Scheduler phân xưởng Chấp nhận</i>).</li>
    <li>Lô đã Gửi / đang có lịch <b>không bị chặn</b> và dùng ngay thông tin mới của mã.</li>
    <li>Vô hiệu / kích hoạt lại mã không cần chấp nhận. Bảng <b>Lịch sử</b> có cột <b>Chấp Nhận</b> và đơn vị cỡ lô.</li>
</ul>

<h3 id="ban-thanh-pham-can-nhieu-lan">Cân Nguyên Liệu nhiều lần</h3>
<p>
    Không tick <b>Cân nhiều lần</b> thì mỗi lô có một lịch Cân NL như trước. Tick <b>Cân nhiều lần</b> và nhập tỷ lệ (ví dụ
    <b>3:1</b>) thì khi <b>Gửi</b> kế hoạch, mỗi lô có <b>một lịch Cân NL cho từng lần cân</b> (2 – 5 lần), mang tên đã khai (ví
    dụ <i>Sản phẩm-Lô-Cân NL PC2</i>):
</p>
<ul>
    <li><b>Khối lượng</b> lý thuyết của từng lần cân chia theo tỷ lệ cỡ lô (3:1 → lần 1 = 75%, lần 2 = 25%; 1:1 = chia đôi).</li>
    <li><b>Định mức riêng</b>: mỗi lần cân khai phòng và thời gian riêng ở Định Mức › Sản Xuất › Cân NL (một dòng cho mỗi lần cân).</li>
    <li><b>Pha Chế chờ cân xong tất cả các lần.</b> Mọi lần cân đều cấp cho Pha Chế (lô không có PC thì THT); Pha Chế chia nhiều
        mẻ thì lấy <b>mẻ đầu tiên</b> làm mốc.</li>
    <li><b>Khác phòng cân thì song song, cùng phòng cân thì liên tục</b>: lần sau xếp vào đúng phòng của lần trước thì bắt đầu
        <b>ngay khi lần trước xong</b>, giữa hai lần chỉ vệ sinh cấp I (áp cho sắp lịch tự động, Gợi ý lịch cân và kéo thả tay).</li>
    <li>Mỗi lần cân xác nhận hoàn thành riêng.</li>
    <li>Tên lần cân hiện trên lịch sản xuất, danh sách KHSX và trang định mức. <b>Đổi tên</b> sau này thì các lô đã Gửi mà chưa
        hoàn thành lần đó cũng <b>đổi tên theo</b> (lô đã xong giữ tên cũ); còn <b>đổi số lần cân</b> chỉ áp cho lô gửi sau.</li>
</ul>

<h3 id="ban-thanh-pham-pc-tht-nhieu-lan">Pha Chế / Trộn Hoàn Tất nhiều lần</h3>
<p>
    Tick <b>PC nhiều lần</b> (hoặc <b>THT nhiều lần</b>) thì khi <b>Gửi</b> kế hoạch, mỗi lô có <b>một lịch Pha Chế (hoặc Trộn
    Hoàn Tất) cho từng lần</b> (2 – 5 lần), mang tên đã khai (ví dụ <i>Sản phẩm-Lô-PC hạt</i>, <i>Sản phẩm-Lô-Cán ép</i>):
</p>
<ul>
    <li><b>Song song</b>: chia lô theo tỷ lệ khối lượng; các lần không chờ nhau, cùng chờ công đoạn trước (PC: mọi lần Cân NL xong;
        THT: mọi lần PC xong), có thể chạy cùng lúc ở nhiều phòng. Công đoạn sau chờ <b>xong mọi lần</b> (tính từ lần kết thúc
        muộn nhất, cộng thời gian biệt trữ).</li>
    <li><b>Nối tiếp</b>: <b>cả lô</b> đi lần lượt qua từng lần (mỗi lần 100% cỡ lô), vd <i>Trộn đồng nhất → Cán ép → Trộn hoàn
        tất</i>; lần sau bắt đầu sau khi lần trước xong; công đoạn sau chờ lần cuối.</li>
    <li><b>Định mức riêng</b> từng lần ở Định Mức › Sản Xuất › Pha Chế / Trộn Hoàn Tất. Định mức của <b>lần tách</b> chọn được cả
        phòng của công đoạn kia (vd lần THT <i>Cán ép</i> chạy ở phòng Pha Chế S1).</li>
    <li>Hai lần của cùng một lô chạy liền nhau trong một phòng thì giữa hai lần chỉ <b>vệ sinh cấp I</b>; có lô khác chen giữa
        thì vệ sinh cấp II.</li>
    <li><b>Xác nhận hoàn thành chỉ ở lần chính</b> (lần có khối lượng lớn nhất; bằng nhau như Nối tiếp hoặc Song song 1:1 thì lấy
        lần sau cùng), sản lượng tính cho cả lô. Các lần còn lại tự hoàn thành khi Trả phòng (xem hướng dẫn Lịch Sản Xuất ›
        Xác Nhận Hoàn Thành).</li>
    <li>Danh sách BTP ghi <i>song song</i> / <i>nối tiếp</i> dưới tên các lần. Đổi ô này rồi <b>Lưu</b> thì các lô đã Gửi mà chưa
        Nhận phòng / chưa hoàn thành lần nào của công đoạn đó được <b>nối lại</b> theo cách mới (thông báo số dòng đã nối lại);
        lô đã có lịch thì sắp lại để giờ chạy theo cách nối mới.</li>
    <li>THT xếp vào phòng liên kết với phòng PC (<i>Dữ Liệu Gốc › Phòng Sản Xuất</i>, nút <i class="fas fa-link"></i>); liên kết
        này không áp cho các lần THT nối tiếp thứ 2 trở đi. Phòng PC chỉ liên kết một phòng THT thì các lần THT song song vẫn
        chạy lần lượt trong phòng đó.</li>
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
