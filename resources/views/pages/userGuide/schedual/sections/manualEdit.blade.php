<p>
    Lô đã có trên Gantt (do sắp lịch tự động hoặc thả tay) được chỉnh trực tiếp trên biểu đồ: kéo sang giờ / phòng khác,
    kéo dãn thời lượng, sửa giờ chính xác, đổi cấp vệ sinh, xoá lịch... Kéo thả trên Gantt chỉ là <b>bản nháp</b> cho tới
    khi bấm lưu.
</p>
<p>
    Tài khoản nhóm quyền <b>Weighing Scheduler</b> (không có Admin / Schedualer) chỉ kéo / sửa / xoá được <b>lịch cân</b> và
    <b>Sự Kiện Khác ở phòng cân</b>, chỉ thả vào phòng cân; nhóm quyền <b>Offline SP Scheduler</b> chỉ với <b>lịch ĐGTC Offline</b> và
    <b>Sự Kiện Khác ở khu ĐGTC</b>, chỉ thả ĐGTC vào khu liên kết với phòng ĐGSC và không sớm hơn lúc ĐGSC xong. Chọn lẫn
    lịch khác rồi kéo hoặc xoá thì phần mềm báo và giữ nguyên. Có cả hai nhóm thì làm được với cả hai loại lịch (xem
    <a href="#phan-quyen">Quyền Truy Cập</a>).
</p>

<h3>Chọn lô</h3>
<ul>
    <li><b>Bấm</b> vào thanh lô để chọn (viền nổi bật); bấm lần nữa để bỏ chọn. Chọn được nhiều lô, kể cả ở nhiều phòng.</li>
    <li>Các nút 🚫, ✅, 🚿, 🆚 trên thanh công cụ và hộp thoại sửa giờ áp dụng cho <b>các lô đang chọn</b>; nút
        <b>Gợi ý lịch cân</b> / <b>Ghép cân chung</b> xếp công đoạn cân cho các lô PC / THT / ĐH / BP đang chọn (xem
        <a href="#sap-lich-can">Sắp lịch cân bán tự động</a>).</li>
</ul>

<h3>Kéo thả và lưu</h3>
<ol class="ug-steps">
    <li>Kéo thanh lô sang giờ khác hoặc phòng khác; kéo mép thanh để đổi thời lượng. Lô bám theo bước 15 phút. Đang chọn
        nhiều lô thì kéo một lô trong nhóm, <b>cả nhóm dời cùng một khoảng</b>. Thả vào phòng không có định mức cho sản
        phẩm thì báo <b>Thiếu Định Mức</b> (nêu lô và phòng thiếu định mức), lô được trả về đúng giờ / phòng cũ.</li>
    <li><b>Hút sát:</b> thả lô cách lô (hoặc lịch vệ sinh) đứng trước cùng phòng, cùng công đoạn <b>không quá 1 giờ</b> thì
        lô được kéo sát vào; thả đè lên lô trước thì lô được lùi ra ngay sau lô đó. Không áp cho Cân và Bảo trì.</li>
    <li><b>Lịch cân:</b> kéo hoặc kéo dãn lịch cân (Cân NL, Cân NL khác) thì lịch vệ sinh của nó dời theo, luôn nằm ngay sau
        khi cân xong, cùng phòng; kéo riêng vệ sinh đi chỗ khác thì nó quay về sát sau lịch cân.</li>
    <li><b>Cân NL nhiều lần:</b> kéo lần sau vào <b>cùng phòng</b> với lần trước thì lần sau tự về <b>liền sau</b> lần trước (vệ
        sinh lần trước thành VS-I); kéo sang phòng khác thì vệ sinh lần trước trả về VS-II. Kéo lần trước thì lần sau cùng phòng
        chạy theo.</li>
    <li><b>ĐGSC ở phòng Online:</b> kéo thả hoặc kéo dãn ĐGSC (kể cả các lô ĐGSC bị đẩy theo) thì <b>ĐGTC cùng lô dời theo cùng
        giờ ngay trên Gantt</b>, vào khu liên kết với phòng, vệ sinh theo định mức của khu ĐGTC. Phần ĐGTC đi theo tính vào số
        <b>thay đổi chưa lưu</b>; Hủy thay đổi hoặc <span class="ug-key">Ctrl</span> + <span class="ug-key">Z</span> trả cả ĐGTC về.
        Bấm 💾 thì phần mềm đặt lại ĐGTC theo ĐGSC. Kéo riêng ĐGTC thì ĐGSC không đổi.</li>
    <li><b>ĐGSC ở phòng Offline:</b> ĐGTC không đi cùng giờ. Nhưng dời ĐGSC <b>trễ</b> tới mức ĐGTC đã có lịch bắt đầu trước khi
        ĐGSC xong thì bấm 💾 xong, ĐGTC <b>tự đẩy lùi</b> ra sau lúc ĐGSC xong, mang nhãn <b>⚠ Bị đẩy lùi</b>; hộp thông báo
        sau khi lưu liệt kê các ĐGTC bị đẩy (xem <a href="#dgtc-offline">Sắp lịch ĐGTC Offline</a>).</li>
    <li><b>Lô phía sau bị đè:</b> khi tắt <span class="ug-emoji">🔀</span>, các lô phía sau trong cùng phòng bị chồng lấn
        được đẩy trễ ra vừa đủ, gặp khoảng trống thì dừng. Bật <span class="ug-emoji">🔀</span> trước khi kéo thì các lô
        phía sau và các công đoạn sau của lô dời theo cả chuỗi; lô thuộc chiến dịch có thể dời cả chiến dịch.</li>
    <li>Kéo nhầm: bấm nút <b>Nháp (n)</b> hoặc <span class="ug-key">Ctrl</span> + <span class="ug-key">Z</span> để hoàn tác
        từng thao tác kéo thả (n = số thao tác hoàn tác được).</li>
    <li>Bấm <span class="ug-emoji">💾</span> hoặc <span class="ug-key">Ctrl</span> + <span class="ug-key">S</span> để lưu.
        Thanh lô chưa lưu có viền cam đứt nét. Đóng trang khi chưa lưu thì mất các thay đổi. Khối cân nháp của
        <a href="#sap-lich-can">Gợi ý lịch cân</a> được lưu cùng lúc; bấm ✕ ở <b>Thay đổi chưa lưu</b> thì khối nháp bị bỏ.
        Phần mềm từ chối lưu thì thông báo ghi <b>đúng lý do</b> (vd ngoài phạm vi nhóm quyền, khu thiếu định mức ĐGTC).</li>
    <li>Xong việc, bấm <span class="ug-emoji">📤</span> <b>Submit lịch</b> để các bộ phận khác thấy lịch mới. Submit bị chặn
        nếu còn lô vi phạm nặng hoặc chưa đạt chính sách sản lượng (xem <a href="#chinh-sach-san-luong">Chính sách sản lượng</a>).</li>
</ol>

<h3>Sửa giờ chính xác</h3>
<p>
    <b>Bấm đúp</b> vào thanh lô (hoặc bấm nút ✏️ trên thanh) để mở hộp thoại <b>Cập nhật lịch sản xuất</b>: sửa
    <b>Định mức SX (h)</b>, <b>Thời gian bắt đầu / kết thúc</b>, <b>Phòng</b> (chỉ các phòng có định mức). Đổi định mức
    hoặc giờ bắt đầu thì giờ kết thúc tự tính lại. Chọn chế độ di chuyển:
</p>
<ul>
    <li><b>Di chuyển cả chiến dịch</b>: các lô cùng chiến dịch dời theo.</li>
    <li><b>Di chuyển các lô được chọn</b>: chỉ dời các lô đang chọn; các lô này phải <b>cùng một chiến dịch</b>.</li>
</ul>
<p>Sửa ĐGSC ở phòng Online thì ĐGTC của lô cũng dời theo cùng giờ; khu ĐGTC bận hoặc chưa liên kết thì hiện hộp cảnh báo
    <b>ĐGTC Online</b>.</p>
<p>
    Lịch cân ghép chung (nhiều lô cùng giờ bắt đầu, cùng phòng cân, hiện thành một khối) luôn dời <b>nguyên khối</b> ở cả
    hai chế độ, kể cả lô trong khối thuộc chiến dịch khác. Với <b>Di chuyển cả chiến dịch</b>, các khối cân được xếp nối
    tiếp nhau; Định mức SX trong hộp thoại chỉ áp cho khối đang sửa, các khối khác giữ nguyên thời lượng.
</p>
<p>Bấm <b>Lưu</b> là lưu ngay, không qua nút 💾.</p>

<h3>Thao tác chuột nhanh</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 220px">Thao tác</th><th>Tác dụng</th></tr></thead>
        <tbody>
            <tr><td><span class="ug-key">Ctrl</span> + bấm đúp</td><td>Tập trung lô: tô nổi cả chuỗi công đoạn của lô (hoặc của các lô đang chọn), làm lại để tắt.
                Các công đoạn được nối bằng <b>đường mũi tên</b> từ cuối công đoạn trước tới đầu công đoạn sau, suốt chuỗi Cân → ĐGSC →
                ĐGTC; nhãn ghi thời gian BTP nằm chờ (<i>chờ 5h</i>, <i>chờ 2,5 ngày</i>; xanh &lt; 24 giờ, vàng 24 – 72 giờ, đỏ &gt; 72 giờ;
                đỏ nét đứt <i>chồng Xh</i> khi công đoạn sau bắt đầu trước khi công đoạn trước xong).
                <ul class="mb-0">
                    <li><b>ĐGSC ở phòng Online → ĐGTC</b>: đường nối từ <b>đầu</b> khối ĐGSC (móc bên trái) vào đầu khối ĐGTC, nhãn
                        <i>Online</i>; ĐGTC bắt đầu trước ĐGSC thì nhãn đỏ <i>Online: ĐGTC BĐ sớm Xh</i>. Phòng Offline nối từ cuối
                        ĐGSC, nhãn <i>chờ …</i> như công đoạn khác.</li>
                    <li>Công đoạn liền trước <b>chưa có lịch</b> (khối xanh đậm thiếu lịch): đường nối nhảy từ công đoạn gần nhất đã có
                        lịch, nhãn ghi thêm tên công đoạn thiếu bằng chữ xanh đậm, vd <i>thiếu THT, ĐH · chờ 8,5 ngày</i>.</li>
                </ul></td></tr>
            <tr><td><span class="ug-key">Alt</span> + bấm</td><td>Kéo lịch vệ sinh của các lô đang chọn về sát ngay sau lô.</td></tr>
            <tr><td><span class="ug-key">Shift</span> + bấm</td><td>Sao chép thông tin các lô đang chọn (tên, phòng, giờ bắt đầu, kết thúc, công đoạn) để dán sang Excel.</td></tr>
            <tr><td>Chuột phải › <b>Tự động điều chỉnh lỗi đen</b></td><td>Giữ nguyên lô vừa bấm, dời các công đoạn trước / sau của chính lô đó tới chỗ trống gần nhất để hết lỗi sai thứ tự công đoạn (màu đen). Kết quả là bản nháp, kiểm tra rồi bấm 💾.</td></tr>
            <tr><td>Chuột phải › <b>Xem trước chuỗi</b></td><td>Lọc Gantt chỉ còn các phòng có công đoạn của lô, tô bóng chuỗi để xem lô đi qua những phòng nào, lúc nào.</td></tr>
            <tr><td>Chuột phải › <b>Lịch sử tịnh tuyến</b></td><td>Xem các lần lô bị dời do <a href="#tinh-tuyen-lich">tịnh tuyến lịch</a> (chỉ tài khoản có quyền).</td></tr>
        </tbody>
    </table>
</div>

<h3>Xoá lịch</h3>
<ul>
    <li><span class="ug-emoji">🚫</span>: xoá lịch của các lô đang chọn, lô quay về danh sách KHSX.</li>
    <li><span class="ug-emoji">🗑️</span>: chọn <b>Xóa Lịch Từ Ngày</b>, chọn <b>Xóa theo công đoạn</b> hoặc
        <b>Xóa theo phòng SX</b>, bấm <b>Xóa</b>. Thường dùng trước khi sắp lịch tự động lại từ một ngày.
        Lô đã nhận phòng hoặc đã hoàn thành không bị xoá.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-lock"></i>
    <div>
        <b>Khóa TTSX:</b> khi bạn sửa lịch thủ công mà chưa bật khoá, phần mềm tự khoá Nhận / Trả phòng của phân xưởng
        (hiện áp dụng cho PXV1) để trang Thực Thi Sản Xuất không đổi lịch cùng lúc với bạn. Khoá tự mở sau 10 phút không
        thao tác. Phần mềm tự khoá <b>không hiện hộp thông báo</b>: bạn chỉ thấy nút ở thanh trên cùng chuyển sang đỏ
        <b>Đang khóa TTSX</b>. Sắp lịch xong nhớ bấm nút <b>Đang khóa TTSX</b> (cạnh ô lọc phòng), hoặc
        <span class="ug-key">Ctrl</span> + <span class="ug-key">L</span>, để mở khoá. Nhóm quyền
        <b>Weighing Scheduler</b> chỉ khoá <b>các phòng cân</b> của phân xưởng (nút hiện <b>Khóa TTSX cân</b>); nhóm quyền
        <b>Offline SP Scheduler</b> chỉ khoá <b>các khu ĐGTC</b> (nút hiện <b>Khóa TTSX ĐGTC</b>).
    </div>
</div>
