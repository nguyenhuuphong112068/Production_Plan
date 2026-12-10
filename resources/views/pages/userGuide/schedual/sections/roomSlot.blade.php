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
    <li><b>Tránh ngày nghỉ:</b> lô không bắt đầu trong ngày nghỉ, nhưng lô đang chạy dở thì được chạy xuyên qua.</li>
    <li><b>Chọn phòng</b> cho giờ bắt đầu sớm nhất. Riêng Đóng gói khi bật <i>Hạn chế xuống khuôn</i>: ưu tiên phòng
        đang gắn đúng khuôn nếu chỉ bắt đầu trễ hơn không quá <i>Trễ tối đa để giữ khuôn</i> (mặc định 72 giờ).</li>
    <li><b>Ghi lịch</b> (kèm lịch vệ sinh ngay sau lô) rồi xếp tiếp công đoạn sau của lô theo cùng cách. Việc xếp
        tiếp áp dụng cho <b>mọi lô</b>, tới công đoạn cuối đã chọn trong hộp thoại. "Ngay" nghĩa là được xếp liền trong
        lượt, còn giờ bắt đầu vẫn theo bước 1-4: nếu phòng của công đoạn sau đang bận thì giữa hai công đoạn có khoảng chờ.</li>
</ol>

<h3>Lô tách nhiều lần (Cân NL, Pha chế, Trộn hoàn tất)</h3>
<ul>
    <li><b>Cân NL nhiều lần</b> (bước CNL): mỗi lần cân xếp theo định mức của lần đó. Lần 2 vào <b>phòng khác</b> thì chạy song
        song với lần 1; vào <b>đúng phòng của lần 1</b> thì bắt đầu ngay khi lần 1 xong, vệ sinh giữa hai lần hạ xuống cấp I.
        Phòng của lần 1 đã có lịch khác ngay sau lần 1 thì lần 2 chọn phòng khác; chỉ còn phòng đó thì xếp khe trống sớm nhất.
        Pha chế chờ xong mọi lần cân.</li>
    <li><b>Pha chế / Trộn hoàn tất 2 lần</b> chạy <b>song song</b> (mặc định) hoặc <b>nối tiếp</b> theo ô <i>Các lần chạy</i> ở
        Danh Mục › Bán Thành Phẩm:
        <ul>
            <li>Song song: hai lần không chờ nhau, cùng chờ công đoạn trước; xếp xong lần 1 thì lõi xếp luôn lần 2 trong cùng
                lượt. Công đoạn sau tính mốc từ lần <b>kết thúc muộn nhất</b>, cộng thời gian chờ.</li>
            <li>Nối tiếp: lần 2 bắt đầu sau khi lần 1 xong (không cộng thời gian chờ giữa hai lần); công đoạn sau chờ lần cuối.</li>
            <li>THT vào phòng liên kết với phòng PC: phòng PC chỉ liên kết một phòng THT thì hai lần THT song song vẫn chạy lần
                lượt trong phòng đó.</li>
        </ul></li>
    <li>Khối lượng lý thuyết của lô chia cho từng lần theo tỷ lệ đã khai (ví dụ 1:1 là mỗi lần một nửa).</li>
    <li>Kéo thả tay trên Gantt: dời một lần không tự đẩy công đoạn sau theo, nhưng công đoạn sau hiện màu <b>Sai thứ tự công
        đoạn</b> nếu bắt đầu trước khi các lần nó chờ xong. Chuột phải lên lần đó › <b>Tự động điều chỉnh lỗi đen</b> sẽ dời
        công đoạn sau ra sau lần kết thúc muộn nhất.</li>
    <li>Thả công đoạn sau bằng tay sớm hơn mốc trên thì lô bị kéo về đúng mốc.</li>
    <li>Xoá lịch: xoá <b>lần 1</b> thì xoá cả lần 2 và các công đoạn sau của lô (xoá PC1 → xoá PC2, xoá THT1 → xoá THT2);
        xoá <b>lần 2</b> thì giữ lần 1. Xoá lịch cân chỉ xoá đúng lần cân đó.</li>
</ul>

<h3>Đóng gói sơ cấp (ĐGSC) → Đóng gói thứ cấp (ĐGTC)</h3>
<p>
    Mỗi phòng ĐGSC khai các khu ĐGTC nhận hàng và <b>hình thức chuyển</b> ở <i>Dữ Liệu Gốc › Phòng Sản Xuất</i>, nút
    <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-link"></i></span>. Sắp lịch tự động và xếp tay đều theo khai báo này.
</p>
<ul>
    <li>ĐGTC của lô chỉ được xếp vào các khu đã liên kết với phòng ĐGSC của lô đó. Phòng chưa liên kết thì xếp vào mọi khu có
        định mức ĐGTC.</li>
    <li><b>Online</b> (mặc định): dây chuyền ĐGSC nối thẳng sang ĐGTC, hai bước <b>chạy song song</b>. ĐGTC bắt đầu sớm nhất
        <b>cùng lúc với ĐGSC</b>. Với chiến dịch, từng lô ĐGTC bắt đầu cùng lô ĐGSC tương ứng.</li>
    <li><b>Offline</b>: ĐGSC chạy xong mới chuyển hàng ra khu ĐGTC. ĐGTC bắt đầu sớm nhất <b>khi ĐGSC kết thúc</b>.</li>
    <li>Giữa ĐGSC và ĐGTC không áp thời gian chờ. Sản phẩm chỉ làm ĐGTC xếp như công đoạn thường (sau công đoạn trước, cộng
        thời gian chờ Đóng gói).</li>
    <li>Thả tay ĐGTC sớm hơn mốc trên thì lô bị kéo về đúng mốc. Lịch tô màu <b>Sai thứ tự công đoạn</b> khi ĐGTC Online bắt
        đầu trước ĐGSC, hoặc ĐGTC Offline bắt đầu trước khi ĐGSC xong.</li>
</ul>
<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Online chỉ đặt <b>mốc sớm nhất</b> = giờ bắt đầu ĐGSC. Nếu khu ĐGTC đang bận (bảo trì, lô khác) thì ĐGTC lùi tới khi
        khu trống. Tịnh tuyến khi Nhận / Trả phòng dịch ĐGTC đúng bằng độ dịch của ĐGSC nên vẫn giữ Online / Offline (xem
        <a href="#tinh-tuyen-lich">Tịnh tuyến lịch</a>).</div>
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
