<p>
    Khi lô thực tế chạy sớm hoặc trễ hơn lịch, phần mềm tự <b>dịch các lô bị ảnh hưởng</b> trên lịch lý thuyết để lịch luôn sát
    thực tế. Bật / tắt bằng công tắc <b>Xác nhận và điều chỉnh lịch theo thời gian thực</b> (thử nghiệm) ở trang Xác Nhận Hoàn
    Thành, theo từng phân xưởng; chỉ người được phép mới đổi công tắc.
</p>

<h3>Khi nào lịch được dịch</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 220px">Thao tác</th><th>Cách dịch</th></tr></thead>
        <tbody>
            <tr><td>Bấm <b>Nhận phòng</b> trễ từ <b>30 phút</b> so với giờ bắt đầu lý thuyết</td><td><b>Chỉ đẩy trễ</b>: giờ kết thúc dự kiến = giờ kết thúc lý thuyết + độ trễ bắt đầu.</td></tr>
            <tr><td>Bấm <b>Nhận phòng</b> lô sản xuất <b>lệch thứ tự</b> (nhận sớm một lô xếp sau)</td>
                <td>Phòng coi như bận từ lúc nhận phòng tới <b>giờ dự kiến trả phòng</b> (giờ nhận + thời lượng lý thuyết). Lô chưa Nhận
                    phòng đứng <b>trước</b> lô này trên lịch lý thuyết mà đè lên khoảng đó được đẩy ra sau giờ dự kiến trả phòng, các lô
                    sau dịch theo; khi Trả phòng được kéo về theo giờ trả thực tế. Lô chia thị trường cùng nhóm (Đóng gói) và phòng
                    đôi gói đầu không bị đẩy.</td></tr>
            <tr><td>Bấm <b>Trả phòng</b> (công tắc đang bật)</td><td>Dịch <b>2 chiều</b> theo giờ trả phòng, chỉ bù phần chênh còn lại so với giờ dự kiến.</td></tr>
            <tr><td><b>Tự động mỗi giờ</b> (đầu giờ): lô đã quá giờ bắt đầu lý thuyết từ <b>30 phút</b> mà <b>chưa Nhận phòng</b>,
                    giờ bắt đầu nằm trong <b>2 ngày</b> gần nhất, ở phòng <b>đang không mở</b> (Sẵn Sàng)</td>
                <td><b>Chỉ đẩy lui, không kéo sớm</b>: dời chính lô đó tới giờ quét (mốc 15 phút của giờ quét, vd. quét 08:00 thì dời về 08:00; vướng lịch bảo trì thì dời ra
                    sau), các lô sau dịch theo. Lô vẫn chưa Nhận phòng thì giờ sau bị dời tiếp. Lô quá giờ hơn 2 ngày không bị dời.
                    Lô quá giờ của phòng đang mở (Phòng Bận, Chờ / Đang VS sau BT) không bị dời theo dòng này (xem dòng dưới).<br>
                    Lần quét trùng lúc người sắp lịch đang sắp lịch thủ công (<b>Khóa TTSX</b>, kể cả khóa phòng cân), phân xưởng đang
                    <b>sắp lịch tự động</b>, hoặc đang có <b>Nhận / Trả phòng</b> chưa xong thì bỏ qua và <b>thử lại sau 15 phút</b>
                    (lô đã dời trước khi gặp khóa giữ nguyên).</td></tr>
            <tr><td><b>Tự động mỗi giờ</b> (cùng lần quét trên): phòng <b>đang mở</b> bởi lô sản xuất đã quá <b>giờ dự kiến trả
                    phòng</b> (Nhận phòng + thời lượng theo lịch) từ <b>30 phút</b> mà chưa Trả phòng</td>
                <td><b>Chỉ đẩy lui</b>: coi lô đang chạy xong lúc giờ quét, đẩy các lô sau trên phòng và công đoạn sau của chúng tới giờ
                    quét (khoảng trống trên lịch hấp thụ trước). Lô đang chạy giữ nguyên. Giờ sau vẫn chưa Trả phòng thì đẩy tiếp, không
                    giới hạn thời gian. Trả phòng sớm hơn mốc đã đẩy thì lô sau
                    vẫn giữ mốc đó (chênh dưới 1 giờ).<br>
                    <b>Chưa quá giờ</b> dự kiến trả phòng: lô chưa Nhận phòng đứng sau mà bắt đầu <b>trước giờ dự kiến trả phòng từ 30
                    phút</b> trở lên (kể cả lô nhận lệch thứ tự đang đè lên khoảng giữ phòng) được đẩy ra sau giờ đó, các lô sau dịch theo;
                    chồng ít hơn 30 phút thì để khoảng trống trên lịch hấp thụ. Lịch sử tịnh tuyến ghi <i>đang giữ phòng, đẩy lô đè lên
                    khoảng giữ phòng</i>.</td></tr>
            <tr><td>Bấm <b>Nhận phòng BT</b> (lịch Bảo trì / Hiệu chuẩn / Tiện ích) hoặc nhận phòng <b>Sự kiện khác</b></td>
                <td><b>Chỉ đẩy lui</b>: phòng coi như bận từ lúc nhận phòng tới <b>giờ dự kiến trả phòng</b> = giờ nhận phòng +
                    thời lượng lịch BT / sự kiện theo lý thuyết (gồm vệ sinh sau, nếu có). Lô sản xuất chưa Nhận phòng nằm đè lên khoảng này (kể cả
                    lô vốn đã chồng giờ với lịch BT trên lịch lý thuyết) được đẩy ra sau giờ đó, các lô sau và công đoạn sau dịch theo.</td></tr>
            <tr><td><b>Tự động mỗi giờ</b> (cùng lần quét trên): phòng <b>đang mở</b> bởi lịch BT / HC / TI hoặc sự kiện khác</td>
                <td><b>Chỉ đẩy lui</b>: còn lô đè lên khoảng bảo trì dự kiến thì đẩy ra sau; quá giờ dự kiến trả phòng từ
                    <b>30 phút</b> mà chưa Trả phòng thì coi bảo trì xong lúc giờ quét và đẩy các lô sau tới giờ quét, giờ sau đẩy tiếp.</td></tr>
            <tr><td>Bấm <b>Trả phòng</b> lần cuối của lịch BT / sự kiện khác (Trả phòng vệ sinh sau BT / sự kiện, hoặc Trả phòng HC /
                    sự kiện không vệ sinh)</td>
                <td>Dịch <b>2 chiều</b> theo giờ trả phòng, so với mốc các lô đã được đẩy theo lúc Nhận phòng BT / quét quá giờ.
                    Trả phòng phần bảo trì / sự kiện còn chờ vệ sinh thì chưa dịch.</td></tr>
            <tr><td>Bấm <b>Khôi phục</b> bản sao lưu lịch (hộp thoại Sắp lịch tự động)</td>
                <td>Lô đã Nhận phòng giữ nguyên; xếp lại ngay các phòng đang mở như lượt quét mỗi giờ (đẩy lui lô đè lên khoảng giữ
                    phòng). Phòng chưa kịp xếp thì lượt quét kế tiếp (khoảng 15 phút) làm nốt. Xem
                    <a href="#ket-qua-sao-luu">Sao lưu và khôi phục</a>.</td></tr>
            <tr><td>Bấm ✓ / ✓✓ ở Xác Nhận Hoàn Thành</td><td>Không dịch lịch.</td></tr>
        </tbody>
    </table>
</div>

<h3>Lô nào bị dịch</h3>
<ul>
    <li>Lô kế tiếp trên <b>cùng phòng</b> và công đoạn kế tiếp của <b>cùng lô</b>, lan truyền tiếp cho tới khi khoảng trống trên
        lịch hấp thụ hết độ lệch. Thứ tự lô giữ nguyên.</li>
    <li><b>Trễ</b>: khoảng trống hấp thụ độ trễ. <b>Sớm</b>: chỉ kéo sớm đúng lượng lô trước sớm lên, khoảng trống cố ý vẫn giữ;
        không kéo sớm hơn hiện tại và ngày có NL/BB.</li>
    <li><b>Ngày nghỉ</b> (theo phân xưởng: ngày phân xưởng đi làm ở Ngày Làm Việc Ngoại Lệ là ngày thường): dịch trễ thì được chạy trong ngày nghỉ (tăng ca) để hấp thụ trễ; lô vắt ngang ngày nghỉ chỉ lấn phần nghỉ
        vừa đủ. Kéo sớm thì không tăng ca.</li>
    <li><b>Phòng cân</b> (Cân nguyên liệu, Cân NL khác): Nhận phòng / Trả phòng ở phòng cân <b>chỉ dịch các lịch trên chính phòng
        cân đó</b> (vd. nhận / trả phòng W4 thì chỉ dịch lịch W4), không dịch Pha chế hay công đoạn sau. Ngược lại, lô ở công
        đoạn khác chạy sớm / trễ cũng không làm dịch lịch cân. Các lô cân cùng nhóm đang chồng giờ nhau vẫn giữ chồng giờ khi bị đẩy.</li>
    <li><b>Lô Pha chế / Trộn hoàn tất nhiều lần</b>: các lần <b>song song</b> thì công đoạn sau dịch theo lần <b>kết thúc muộn
        nhất</b>; các lần <b>nối tiếp</b> thì lần sau dịch theo lần trước (khai ở Danh Mục › Bán Thành Phẩm). Lần chạy ở phòng của
        công đoạn kia (vd THT2 ở phòng PC S1) được Nhận / Trả phòng và dịch lịch ở chính phòng đó.</li>
    <li><b>ĐGSC Online ↔ ĐGTC</b>: phòng ĐGSC Online và khu ĐGTC liên kết luôn giữ 2 dòng của lô <b>cùng giờ</b> (bắt đầu và kết
        thúc). Nhận phòng, trễ, hay lô quá giờ bị quét ở một bên thì bên kia và các lô sau ở <b>cả hai nơi</b> dịch theo. Nhận
        phòng một bên trễ <b>dưới 30 phút</b> thì chỉ dời bên kia về đúng giờ nhận, không đẩy các lô sau. Lịch sử ghi lý do
        <i>ĐGSC / ĐGTC Online chạy cùng giờ</i>.</li>
    <li><b>ĐGSC Offline → ĐGTC</b>: ĐGTC vẫn chạy sau ĐGSC. Khu ĐGTC có Nhận / Trả phòng như phòng sản xuất: nhận / trả khu ĐGTC
        trễ thì các lô sau trong khu bị đẩy theo, lô ĐGTC quá giờ chưa Nhận phòng cũng bị quét mỗi giờ như các công đoạn khác.</li>
</ul>
<p>Mọi lần dịch được ghi lại kèm giờ cũ để có thể hoàn tác. Lần quét tự động ghi người sửa là <i>Tự động (quét lô quá giờ)</i>,
    lý do bắt đầu bằng <i>Tịnh tuyến tự động: quá giờ chưa Nhận phòng</i> (xem ở Lịch Sử Thay Đổi Lịch và chuột phải › Lịch sử
    tịnh tuyến trên lịch).</p>
