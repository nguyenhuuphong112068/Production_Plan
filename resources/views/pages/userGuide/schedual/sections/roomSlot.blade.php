<p>
    Mỗi lô hoặc chiến dịch được đặt vào phòng cho phép <b>bắt đầu sớm nhất</b>, qua 5 bước:
</p>

<ol class="ug-steps">
    <li><b>Tính mốc sớm nhất</b> = ngày muộn nhất trong: ngày bắt đầu sắp lịch (và giờ hiện tại), Ngày có đủ NL /
        Ngày được phép cân (Đóng gói: Ngày có đủ BB), giờ công đoạn trước của lô kết thúc cộng thời gian chờ.</li>
    <li><b>Tìm khoảng trống</b> trong từng phòng có định mức cho sản phẩm và công đoạn đó: khoảng đầu tiên từ mốc trên
        đủ chứa lô (chuẩn bị + sản xuất), kể cả thời gian vệ sinh. Phòng đang chạy lô được tính bận tới giờ dự kiến kết
        thúc. Lô cần khuôn (Đóng gói; Định hình ở phòng có loại máy, hiện là S23, S24) còn phải có ít nhất một khuôn trong định mức, lắp được cho loại máy của phòng,
        <b>rảnh suốt khoảng đó</b>; nếu mọi bộ khuôn đang chạy ở phòng khác thì lô lùi tiếp tới khi có khuôn rảnh.
        Sản phẩm chưa khai báo khuôn vẫn được xếp bình thường nhưng lịch báo <i>Thiếu Khuôn</i>.</li>
    <li><b>Tránh ngày nghỉ:</b> lô không bắt đầu trong ngày nghỉ, nhưng lô đang chạy dở thì được chạy xuyên qua. Ngày nghỉ xét
        <b>theo phân xưởng</b>: ngày phân xưởng đi làm (<a href="{{ route('pages.userGuide.show', 'duLieuGoc') }}#ngay-lam-viec-ngoai-le">Ngày
        Làm Việc Ngoại Lệ</a>, kể cả Chủ nhật) được xếp như ngày thường.</li>
    <li><b>Chọn phòng</b> cho giờ bắt đầu sớm nhất. Riêng Đóng gói khi bật <i>Hạn chế xuống khuôn</i>: ưu tiên phòng
        đang gắn đúng khuôn nếu chỉ bắt đầu trễ hơn không quá <i>Trễ tối đa để giữ khuôn</i> (mặc định 72 giờ).</li>
    <li><b>Ghi lịch</b> (kèm lịch vệ sinh ngay sau lô) rồi xếp tiếp công đoạn sau của lô theo cùng cách. Việc xếp
        tiếp áp dụng cho <b>mọi lô</b>, tới công đoạn cuối đã chọn trong hộp thoại. "Ngay" nghĩa là được xếp liền trong
        lượt, còn giờ bắt đầu vẫn theo bước 1-4: nếu phòng của công đoạn sau đang bận thì giữa hai công đoạn có khoảng chờ.</li>
</ol>

<h3>Lô tách nhiều lần (Cân NL, Pha chế, Trộn hoàn tất)</h3>
<ul>
    <li><b>Cân NL nhiều lần</b> (bước CNL): mỗi lần cân xếp theo định mức của lần đó. Lần sau vào <b>phòng khác</b> thì chạy song
        song; vào <b>đúng phòng của lần trước</b> thì bắt đầu ngay khi lần trước xong, vệ sinh giữa hai lần hạ xuống cấp I.
        Phòng đó đã có lịch khác ngay sau lần trước thì lần sau chọn phòng khác; chỉ còn phòng đó thì xếp khe trống sớm nhất.
        Pha chế chờ xong mọi lần cân.</li>
    <li><b>Pha chế / Trộn hoàn tất nhiều lần</b> (2 – 5 lần) chạy <b>Song song</b> (mặc định) hoặc <b>Nối tiếp</b> theo khai báo ở
        Danh Mục › Bán Thành Phẩm:
        <ul>
            <li>Song song: lô chia theo tỷ lệ khối lượng (1:1 là mỗi lần một nửa, 1:1:1 là mỗi lần một phần ba); các lần không chờ
                nhau, cùng chờ công đoạn trước, có thể chạy cùng lúc ở nhiều phòng. Công đoạn sau tính mốc từ lần <b>kết thúc
                muộn nhất</b>, cộng thời gian chờ.</li>
            <li>Nối tiếp: <b>cả lô</b> đi lần lượt qua từng lần, khối lượng lý thuyết mỗi lần bằng cả cỡ lô; lần sau bắt đầu sau khi
                lần trước xong (không cộng thời gian chờ giữa các lần); công đoạn sau chờ lần cuối. Ví dụ THT 3 lần: THT1 Trộn
                đồng nhất ở S13 → THT2 Cán ép ở S1 → THT3 Trộn hoàn tất ở S13 → Định hình.</li>
            <li><b>Phòng dùng chung:</b> định mức từng lần chọn được cả phòng Pha chế lẫn phòng Trộn hoàn tất. Lần chạy ở phòng
                của công đoạn kia (vd THT2 ở S1) vẫn chiếm phòng như mọi lô khác, hiện trên dòng phòng đó của Gantt và được
                Nhận / Trả phòng ở chính phòng đó.</li>
            <li><b>Hai lần cùng lô liền nhau trong một phòng</b> (vd THT1 rồi THT3 cùng ở S13, không lô nào chen giữa): giữa hai lần
                chỉ vệ sinh cấp I, lần sau được bắt đầu ngay sau VS-I. Lúc lô đang ở phòng khác, phòng S13 vẫn nhận lô khác chen
                vào; có lô chen thì sau THT1 là VS-II như thường.</li>
            <li>THT vào phòng liên kết với phòng PC: phòng PC chỉ liên kết một phòng THT thì các lần THT song song vẫn chạy lần
                lượt trong phòng đó. Lần THT <b>nối tiếp</b> thứ 2 trở đi không bị gắn phòng theo cách này, chọn phòng theo định
                mức riêng của lần đó.</li>
        </ul></li>
    <li>Kéo thả tay trên Gantt: dời một lần không tự đẩy công đoạn sau theo, nhưng công đoạn sau hiện màu <b>Sai Trình Tự Công
        Đoạn</b> nếu bắt đầu trước khi các lần nó chờ xong. Chuột phải lên lần đó › <b>Tự động điều chỉnh lỗi đen</b> sẽ dời
        công đoạn sau ra sau lần kết thúc muộn nhất.</li>
    <li>Thả công đoạn sau bằng tay sớm hơn mốc trên thì lô bị kéo về đúng mốc.</li>
    <li>Xoá lịch một lần thì xoá luôn <b>các lần sau nó</b> và các công đoạn sau của lô, giữ các lần trước (vd xoá THT2 thì xoá
        THT3, Định hình...; giữ Pha chế và THT1). Xoá lịch theo phòng cũng vậy: xoá ở phòng S1 chỉ xoá từ lần của lô nằm ở S1
        trở đi. Xoá lịch cân chỉ xoá đúng lần cân đó.</li>
    <li>Xác nhận hoàn thành PC / THT nhiều lần chỉ ở <b>lần chính</b>, các lần còn lại tự hoàn thành khi Trả phòng (xem
        <a href="#xac-nhan-hoan-thanh">Xác Nhận Hoàn Thành</a>).</li>
</ul>

<h3>Đóng gói sơ cấp (ĐGSC) → Đóng gói thứ cấp (ĐGTC)</h3>
<p>
    Mỗi phòng ĐGSC khai các khu ĐGTC nhận hàng và <b>hình thức chuyển</b> ở <i>Dữ Liệu Gốc › Phòng Sản Xuất</i>, nút
    <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-link"></i></span>. Sắp lịch tự động và xếp tay đều theo khai báo này.
</p>
<ul>
    <li>ĐGTC của lô chỉ được xếp vào các khu đã liên kết với phòng ĐGSC của lô đó. Phòng chưa liên kết thì xếp vào mọi khu có
        định mức ĐGTC.</li>
    <li><b>Online</b> (mặc định): dây chuyền ĐGSC nối thẳng sang ĐGTC, hai bước <b>chạy song song</b>. ĐGTC bắt đầu cùng lúc với
        ĐGSC (sớm nhất là giờ bắt đầu ĐGSC). Với chiến dịch, từng lô ĐGTC bắt đầu cùng lô ĐGSC tương ứng.</li>
    <li>Xếp tay hoặc dời lịch ĐGSC ở phòng Online (thả từ KHSX, kéo thả, kéo dãn, Sửa nhanh): ĐGTC của lô được xếp <b>cùng giờ</b>
        (cùng giờ bắt đầu và kết thúc) vào khu liên kết, ưu tiên khu lô đang ở, rồi khu còn trống. Mọi khu liên kết đều bận thì
        ĐGTC vẫn xếp cùng giờ và phần mềm báo trùng lịch để bạn xử lý. Dời riêng ĐGTC thì ĐGSC không đổi (xem
        <a href="#chinh-lich-tay">Chỉnh lịch trên Gantt</a>).</li>
    <li><b>Offline</b>: ĐGSC chạy xong mới chuyển hàng ra khu ĐGTC. ĐGTC bắt đầu sớm nhất <b>khi ĐGSC kết thúc</b>.
        <b>Sắp lịch tự động không xếp ĐGTC Offline</b>, xếp tay ĐGSC cũng không kéo ĐGTC theo cùng giờ: người lập lịch (nhóm
        quyền <b>Offline SP Scheduler</b>, hoặc Admin / Schedualer) xếp ĐGTC bằng <a href="#dgtc-offline">Gợi ý ĐGTC</a> hoặc thả
        từ danh sách KHSX (công đoạn <i>10. Đóng Gói Thứ Cấp</i>), chỉ vào khu liên kết, không trước khi ĐGSC xong.</li>
    <li><b>Thiếu định mức ĐGTC</b>: ĐGTC Offline chỉ xếp vào khu đã có định mức ĐGTC của thành phẩm; khu liên kết thiếu định
        mức không được gợi ý, không cho lưu (cả kéo thả). Lô không còn khu nào xếp được thì báo thiếu định mức trên lịch.</li>
    <li><b>ĐGSC Offline bị dời trễ</b> (xếp tay hoặc sắp lịch tự động): ĐGTC Offline đã có lịch mà bắt đầu trước khi ĐGSC xong
        thì <b>tự đẩy lùi</b> tới giờ trống đầu tiên sau lúc ĐGSC xong (khu đang ở hoặc khu liên kết khác có định mức ĐGTC; không khu nào có thì đẩy lùi tại khu đang xếp), giữ thời lượng, không
        chồng lô khác, chỉ dời trễ; lịch được đánh dấu <b>⚠ Bị đẩy lùi</b> để người lập lịch xem lại.</li>
    <li>Giữa ĐGSC và ĐGTC không áp thời gian chờ. Sản phẩm chỉ làm ĐGTC xếp như công đoạn thường (sau công đoạn trước, cộng
        thời gian chờ Đóng gói).</li>
    <li>Thả tay ĐGTC sớm hơn mốc trên thì lô bị kéo về đúng mốc. Lịch tô màu <b>Sai Trình Tự Công Đoạn</b> khi ĐGTC Online bắt
        đầu trước ĐGSC, hoặc ĐGTC Offline bắt đầu trước khi ĐGSC xong.</li>
</ul>
<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Khi tự dịch lịch (Nhận / Trả phòng, quét định kỳ), phòng ĐGSC Online và khu ĐGTC liên kết luôn giữ <b>cùng giờ</b>: một
        bên bị dời thì bên kia và các lô sau ở cả hai nơi dời theo (xem <a href="#tinh-tuyen-lich">Tịnh tuyến lịch</a>).</div>
</div>

<h3>Trường hợp riêng</h3>
<ul>
    <li><b>Lô thẩm định</b> nhiều lô: Pha chế các lô sau ưu tiên cùng phòng với lô thẩm định đầu tiên.</li>
    <li><b>Lô bắt buộc phòng</b> (có chỉ định phòng) hoặc chạy <b>Theo Line</b>: chỉ xét đúng phòng đó.</li>
    <li><b>Đóng gói một phần</b>: thời gian Đóng gói tính theo tỷ lệ phần trăm đóng gói của lô.</li>
    <li>Lô đã có công đoạn sau bắt đầu chạy thì công đoạn trước còn thiếu lịch được <b>bỏ qua</b>, không xếp chen vào.</li>
</ul>

<div class="ug-example">
    <b>Ví dụ</b>
    Lô C Định hình được ở phòng ĐH-01 và ĐH-02. Trộn hoàn tất của lô C xong 10:00 ngày 12/11, lô thương mại không cần chờ.
    ĐH-01 trống từ 14:00 ngày 12/11, ĐH-02 trống từ 08:00 ngày 13/11 → lô C vào ĐH-01 lúc 14:00 ngày 12/11. Nếu ngày 12/11
    là ngày không sắp lịch thì mốc bắt đầu chuyển sang 06:00 ngày 13/11 và phòng nào trống sớm hơn từ mốc đó được chọn.
</div>
