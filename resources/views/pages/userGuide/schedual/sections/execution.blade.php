<p>
    Bảng trạng thái các phòng của phân xưởng: <b>Sẵn Sàng</b> hoặc <b>Phòng Bận</b>. Tổ sản xuất bấm <b>Nhận phòng</b> khi bắt đầu
    một lô / lịch và <b>Trả phòng</b> khi xong (kể cả vệ sinh). Mốc thời gian là <b>giờ hệ thống lúc bấm nút</b>, không sửa tay.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/thuc-thi-san-xuat.png', 'caption' => 'Màn hình Lịch Sản Xuất › Thực Thi Sản Xuất'])

<h3>Thẻ phòng</h3>
<ul>
    <li>Ô tìm phòng / sản phẩm / số lô ở đầu trang; nút <i class="fas fa-sync-alt"></i> tải lại trạng thái các phòng.</li>
    <li>Phòng bận hiện lô đang chạy, thời gian <i>tính từ lúc nhận phòng</i>, nhãn <i>Thẩm định</i> và <i>Thu hồi dư phẩm</i> nếu có.</li>
    <li>Thẻ hiện người được phân công tại phòng lúc này theo <b>Lịch Công Tác › Sản Xuất</b>.</li>
    <li>Khu Đóng gói thứ cấp (ĐGTC) nằm trong nhóm riêng <b>Đóng Gói Thứ Cấp</b> và có thẻ phòng Nhận / Trả phòng như phòng sản
        xuất. Khu khai <i>Khu Vực Không Sắp Lịch Sản Xuất</i> không hiện trên trang này. Khu chưa có máy tính bảng thì lô sản
        xuất Nhận / Trả phòng <b>theo ĐGSC</b> (xem <a href="#thuc-thi-dgtc-theo-dgsc">bên dưới</a>).</li>
    <li>Phòng PC / THT chạy một lần của lô khai PC / THT nhiều lần thuộc công đoạn kia (vd lần THT <i>Cán ép</i> ở phòng Pha
        Chế S1) thì lần đó hiện và được Nhận / Trả phòng ở chính phòng S1.</li>
    <li>Nút <i class="fas fa-history"></i> <b>Lịch sử nhận trả phòng</b>: các lần Nhận phòng, Kết thúc BT, SK / Nhận VS, Trả phòng, thời gian giữ phòng.</li>
</ul>

<h3>Nhận phòng</h3>
<ol class="ug-steps">
    <li>Bấm <b>Nhận phòng</b> trên thẻ phòng Sẵn Sàng.</li>
    <li>Chọn chế độ <b>Nhận phòng sản xuất</b> (lô sản xuất), <b>Nhận phòng BT</b> (lịch Bảo trì / Tiện ích / Hiệu chuẩn đã sắp
        vào phòng) hoặc <b>Sự kiện khác</b> (công đoạn 9: rây nguyên liệu, lấy mẫu, vệ sinh lại... đã sắp vào phòng; mỗi lần chọn
        1 sự kiện, bên phải ghi <i>Có vệ sinh sau</i> / <i>Không vệ sinh</i>). Lọc <i>Tất cả công đoạn</i> hoặc từng công đoạn; ô tìm sản phẩm, số lô, thiết bị, mã.
        Lô mà công đoạn kế tiếp đã xác nhận hoàn thành không hiện trong danh sách. Ở phòng cân, sau tên sản phẩm có nhãn loại
        nguyên liệu: <b>🧪 NL PC</b> / <b>🧪 NL THT</b>, <b>💊 Nang rỗng</b>, <b>🖌️ NL BP</b>, <b>📦 NL ĐG</b> (cùng nhãn trên
        Gantt, xem <a href="#sap-lich-can">Sắp lịch cân bán tự động</a>). Ở phòng Đóng gói (ĐGSC và khu ĐGTC), sau mã thị trường có cờ quốc gia
        (thị trường không phải quốc gia như Tender, ALDE... không có cờ), tiếp theo là qui cách đóng gói của mã TP
        (vd. <i>240 hộp x 3 vỉ x 10 viên</i>).</li>
    <li>Chọn lô / lịch rồi bấm <b>Nhận phòng</b>. Phòng chuyển sang Bận. Nhận phòng trễ so với lịch thì các lô sau được đẩy trễ
        theo; Nhận phòng BT / sự kiện khác thì lô sản xuất đang đè lên khoảng bảo trì / sự kiện dự kiến được đẩy ra sau (xem
        <a href="#tinh-tuyen-lich">Tịnh tuyến lịch</a>).</li>
</ol>

<h4 id="thuc-thi-dgtc-truoc-dgsc">Nhận phòng ĐGTC khi ĐGSC cùng lô chưa Nhận phòng</h4>
<p>
    Nhận ĐGTC trước thì giờ ĐGTC bị chốt, lượt quét chỉ còn đẩy được ĐGSC ra sau, Lịch Sản Xuất báo <b>Sai trình tự</b> (khối
    đen). Thường do phòng ĐGSC quên Trả phòng lô trước. Phần mềm <b>chỉ cảnh báo, không chặn</b>:
</p>
<ul>
    <li>Ở khu ĐGTC, chọn lô trong hộp Nhận phòng (hoặc Đổi sản phẩm) mà ĐGSC cùng lô chưa Nhận phòng thì lô có nhãn vàng
        <span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> ĐGSC &lt;phòng&gt; chưa nhận phòng</span>.</li>
    <li>Bấm Nhận phòng: hộp <b>ĐGSC chưa Nhận phòng</b> ghi phòng ĐGSC của lô, lô phòng đó đang giữ và giờ nhận, kèm việc nên làm
        trước (phòng ĐGSC đã chạy xong lô đang giữ thì <b>Trả phòng</b>, rồi <b>Nhận phòng</b> ĐGSC cho lô này; ĐGSC Offline thì chạy
        xong ĐGSC mới nhận ĐGTC). Bấm <b>Quay lại</b> để không nhận, hoặc <b>Vẫn nhận phòng ĐGTC</b> / <b>Vẫn đổi sản phẩm</b> để
        làm tiếp.</li>
    <li>Ngược lại, thẻ phòng ĐGSC có <b>khung vàng</b> khi ĐGTC cùng lô đã nhận phòng mà phòng chưa nhận: <i>ĐGTC &lt;lô&gt;
        đã nhận phòng tại &lt;khu&gt; từ &lt;giờ&gt;, &lt;phòng&gt; chưa Nhận phòng lô này</i>, kèm việc cần bấm (phòng Bận: xong lô
        đang giữ thì <b>Trả phòng</b> rồi <b>Nhận phòng</b> lô trên; Sẵn Sàng: <b>Nhận phòng</b>; lô cùng nhóm chia thị trường:
        <b>Nhận lô chia TT</b>). Khung mất khi ĐGSC Nhận phòng lô đó. Màn hình công khai <i>Trạng Thái · Sản Xuất</i> không hiện
        khung này.</li>
</ul>
<div class="ug-shot-row">
    @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/thuc-thi-dgtc-canh-bao.png', 'caption' => 'Nhận phòng ĐGTC khi ĐGSC cùng lô chưa Nhận phòng'])
    @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/thuc-thi-dgsc-nhac-dgtc.png', 'caption' => 'Thẻ phòng ĐGSC nhắc Trả phòng / Nhận phòng khi ĐGTC đã nhận trước'])
</div>

<h3>Trả phòng</h3>
<ul>
    <li>Lô sản xuất: bấm <b>Trả phòng</b> khi xong sản xuất và vệ sinh; phòng về Sẵn Sàng. Quên Trả phòng thì sau giờ dự kiến
        trả phòng, mỗi giờ phần mềm tự đẩy lịch các lô sau của phòng (xem <a href="#tinh-tuyen-lich">Tịnh tuyến lịch</a>).</li>
    <li>Lịch BT / TI có vệ sinh: Trả phòng kết thúc bảo trì → phòng ở trạng thái chờ vệ sinh → bấm <b>Nhận phòng vệ sinh sau BT</b>
        → vệ sinh xong bấm Trả phòng. Phòng chỉ giữ lịch hiệu chuẩn (HC): hộp Trả phòng hỏi
        <b>Có vệ sinh phòng sau Hiệu chuẩn không?</b> — chọn <b>Không</b> thì xong, phòng về Sẵn Sàng; chọn <b>Có</b> thì phòng
        chuyển sang chờ vệ sinh và làm tiếp như lịch BT.</li>
    <li>Sự kiện khác: sự kiện lúc tạo chọn <b>Có vệ sinh lại không: Có</b> thì đi như lịch BT — Trả phòng kết thúc sự kiện → phòng
        <b>Chờ VS Sau Sự Kiện</b> → bấm <b>Nhận phòng vệ sinh sau sự kiện</b> → vệ sinh xong bấm Trả phòng. Chọn <b>Không</b> thì
        Trả phòng một lần là xong, phòng về Sẵn Sàng. Lần Trả phòng cuối tự xác nhận hoàn thành sự kiện, không cần qua trang
        Xác Nhận Hoàn Thành.</li>
    <li>Bấm nhầm: nút <b>Hoàn tác</b> trên thẻ, chỉ trong <b>2 phút</b> sau thao tác.</li>
    <li>Nhận nhầm lô: <b>Leader trở lên</b> bấm <b>Đổi sản phẩm</b> trên thẻ phòng đang bận, chọn lô đúng. Lô mới giữ nguyên giờ
        nhận phòng cũ, lô cũ trở về chưa nhận phòng. Không đổi được khi phòng giữ lịch bảo trì, sự kiện khác hoặc lô đã được xác nhận
        ở trang Xác nhận hoàn thành.</li>
    <li>Phòng làm chiến dịch gói đầu (đặt ở Dữ Liệu Gốc → Phòng Sản Xuất, ô <b>Số lô giữ phòng cùng lúc</b>: phòng đôi S3, S7+S8,
        S10+S11 tối đa <b>2 lô</b>; phòng cân LT2 <b>không giới hạn</b> số lô):
        phòng đang Bận với lô sản xuất có thêm nút <b>Nhận lô gói đầu</b>, chỉ chọn được lô <b>cùng mã BTP</b> hoặc <b>tên sản phẩm trùng 7 ký tự đầu</b>
        với mọi lô đang giữ (vd đang giữ Optifen® 400 thì nhận thêm được Optifen® 600; không phân biệt hoa thường). Phòng thường mỗi lần
        nhận thêm <b>1 lô</b>; phòng cân (LT2) mỗi lần chọn được nhiều lô cùng mã BTP.
        Khi giữ lô nhận ở nhiều lượt, <b>Trả phòng</b> hỏi trả lô nào (mặc định lô nhận trước; các lô cân chung cùng một lượt được trả
        chung), phòng vẫn Bận với lô còn lại; trả lượt cuối thì về Sẵn Sàng. Phòng đang giữ lô gói đầu nhận ở nhiều lượt thì không
        Đổi sản phẩm được — dùng Hoàn tác hoặc Trả phòng lô nhầm.</li>
    <li>Đóng Gói (ĐGSC, ĐGTC) lô chia thị trường (1 lô chia nhiều thị trường ở Kế Hoạch Sản Xuất): sau khi Nhận phòng 1 lô, nếu còn lô cùng
        nhóm chia đã sắp lịch vào phòng đó thì thẻ có nút <b>Nhận lô chia TT (n)</b> — nhận thêm 1 hay nhiều lô mà <b>không cần
        Trả phòng</b>. Cỡ lô của mỗi dòng là số lượng phần chia cho thị trường đó (không phải cỡ lô gốc).
        Thẻ hiện số lô và các thị trường đang giữ. Bấm <b>Trả phòng</b> một lần là ghi chung giờ trả phòng cho
        <b>tất cả</b> các lô. Phòng giữ nhiều lô thì không Đổi sản phẩm được.</li>
</ul>

<h3 id="thuc-thi-dgtc-theo-dgsc">Khu ĐGTC Nhận / Trả phòng theo ĐGSC Online</h3>
<p>
    Thanh lọc đầu trang có công tắc chung <b>ĐGTC theo ĐGSC Online: BẬT / TẮT</b>, <b>chỉ Admin thấy</b>, áp cho mọi khu ĐGTC
    của phân xưởng (hiện bật cho PXV1). Bấm công tắc, xác nhận để đổi.
</p>
<ul>
    <li><b>BẬT</b> (khu ĐGTC chưa có máy tính bảng): lô sản xuất của khu <b>không tự Nhận / Trả phòng</b>. Phòng ĐGSC Online liên
        kết Nhận phòng, Trả phòng, Đổi sản phẩm hoặc Hoàn tác thì lô ĐGTC tương ứng được ghi <b>cùng giờ</b>; thông báo có thêm
        <i>· ĐGTC &lt;khu&gt; nhận theo</i> / <i>· ĐGTC &lt;khu&gt; trả theo</i>, thẻ khu ĐGTC đổi ngay. Thẻ khu ĐGTC ghi
        <i class="fas fa-link"></i> <i>Lô sản xuất Nhận / Trả phòng theo ĐGSC</i>, không có nút Trả phòng / Đổi sản phẩm cho lô
        sản xuất. Lịch Bảo trì / Sự kiện khác của khu vẫn tự Nhận / Trả phòng.</li>
    <li><b>TẮT</b>: các khu ĐGTC tự Nhận / Trả phòng như phòng sản xuất khác.</li>
    <li>Cùng công tắc này, ✓ / ✓✓ lô ĐGSC ở trang Xác Nhận Hoàn Thành cũng ghi sang lô ĐGTC (xem
        <a href="#xac-nhan-hoan-thanh">Xác Nhận Hoàn Thành</a>).</li>
</ul>

<h3>PC / THT nhiều lần: sự kiện con</h3>
<p>
    Lô khai PC / THT nhiều lần chỉ xác nhận hoàn thành ở <b>lần chính</b>. Các lần còn lại (sự kiện con) <b>Trả phòng là tự hoàn
    thành</b>: thông báo ghi <i>· sự kiện con "&lt;tên&gt;" tự hoàn thành (không cần xác nhận)</i>, giờ kết thúc sản xuất lấy bằng
    giờ trả phòng trừ thời gian vệ sinh lý thuyết, không ghi sản lượng. Hoàn tác Trả phòng thì gỡ luôn phần tự hoàn thành.
</p>

<div class="ug-callout is-warn">
    <i class="fas fa-user-lock"></i>
    <div>
        <ul class="mb-0">
            <li>Nhân viên phân xưởng chỉ thao tác được trên phòng của phân xưởng mình; phân xưởng khác chỉ xem. EN / QA chỉ xem.
                Mỗi nút Nhận phòng / Nhận phòng vệ sinh / Trả phòng cần quyền riêng.</li>
            <li>Khi người sắp lịch đang bật <b>Khóa TTSX</b> (hoặc phân xưởng đang sắp lịch tự động), Nhận / Trả phòng bị chặn tạm thời.</li>
            <li>Tài khoản nhóm <b>Executor</b> dùng trang <b>Ghi Nhận Sản Xuất</b>: cùng cách thao tác nhưng chỉ thấy các phòng
                mình đang được phân công lúc này; hết ca thì phòng tự biến mất.</li>
        </ul>
    </div>
</div>
<h3>Cảnh báo khi Nhận / Trả phòng bị chặn</h3>
<p>
    Nhận phòng, Trả phòng và Hoàn tác có thể <b>dời lịch</b> các lô sau (tịnh tuyến lịch). Để lịch không bị ghi đè lẫn nhau,
    phần mềm chặn thao tác trong các trường hợp dưới đây. Khi gặp các cảnh báo này, thao tác <b>chưa được lưu</b>: chờ rồi bấm lại.
</p>

<h4>1. Người sắp lịch đang khóa (Khóa TTSX)</h4>
<p>
    Người sắp lịch bật <b>Khóa TTSX</b> trên Gantt (hoặc phần mềm tự khóa khi họ sửa lịch thủ công mà quên khóa). Đầu trang
    Thực Thi hiện dải vàng, và bấm Nhận / Trả phòng sẽ báo lỗi. Khóa tự mở khi người sắp lịch mở khóa hoặc không sắp lịch thêm
    10 phút. Người sắp lịch cân (nhóm quyền <b>Weighing Scheduler</b>) khóa thì <b>chỉ các phòng cân</b> (Cân NL, Cân NL khác)
    bị chặn; các phòng khác vẫn Nhận / Trả phòng bình thường. Tương tự, người sắp lịch ĐGTC Offline (nhóm quyền
    <b>Offline SP Scheduler</b>) khóa thì <b>chỉ các khu ĐGTC</b> bị chặn. Các khóa riêng này <b>không hiện dải vàng</b> đầu
    trang, chỉ báo khi bấm Nhận / Trả phòng ở phòng cân / khu ĐGTC.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/canh-bao-banner-khoa.png', 'caption' => 'Dải cảnh báo đầu trang khi phân xưởng đang bị khóa'])
<div class="ug-shot-row">
    @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/canh-bao-khoa-ttsx.png', 'caption' => 'Người sắp lịch đang khóa TTSX'])
    @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/canh-bao-sap-lich-tu-dong.png', 'caption' => 'Phân xưởng đang chạy sắp lịch tự động'])
</div>

<h4>2. Nhiều người Nhận / Trả phòng cùng lúc</h4>
<ul>
    <li>Hai phòng cùng phân xưởng bấm cùng lúc và cùng phải dời lịch: các thao tác chạy <b>lần lượt</b>, người sau chờ người
        trước dời lịch xong. Thường chỉ chờ vài giây.</li>
    <li>Chờ quá <b>60 giây</b>: thông báo <i>"đang có thao tác khác tịnh tuyến lịch… CHƯA được lưu"</i>, bấm lại.</li>
    <li>Hai người cùng bấm trên <b>một phòng</b>: người bấm sau nhận thông báo phòng đã đổi trạng thái; thẻ phòng tự tải lại,
        kiểm tra rồi thao tác tiếp nếu cần.</li>
</ul>
<div class="ug-shot-row">
    @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/canh-bao-dang-tinh-tuyen.png', 'caption' => 'Phòng khác đang dời lịch quá 60 giây'])
    @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/canh-bao-nguoi-khac-vua-thao-tac.png', 'caption' => 'Người khác vừa thao tác trên cùng phòng'])
</div>

<p class="text-muted small">Sản lượng thực tế, số thùng xác nhận ở <a href="#xac-nhan-hoan-thanh">Xác Nhận Hoàn Thành</a>.
    Màn hình xem nhanh <i>Trạng Thái · Sản Xuất</i> trên trang đăng nhập hiển thị đúng bảng này, không cần đăng nhập.</p>
