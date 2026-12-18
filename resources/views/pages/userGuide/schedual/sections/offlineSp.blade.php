<p>
    Phòng ĐGSC <b>Offline</b> chạy xong mới chuyển hàng ra khu ĐGTC, và sắp lịch tự động <b>không xếp</b> ĐGTC của các lô
    này. Người lập lịch xếp tay ĐGTC theo lịch ĐGSC bằng cụm nút <b>📦 ĐGTC Offline</b> ở cuối thanh trên cùng của Gantt:
    phần mềm gợi ý khu và giờ, hiện thành khối nháp trên lịch, người lập lịch chỉnh tay rồi bấm 💾 để lưu.
</p>
<p>
    Cụm nút chỉ hiện ở phân xưởng có phòng ĐGSC Offline. Người lập lịch ĐGTC Offline dùng nhóm quyền
    <b>Offline SP Scheduler</b>: làm được mọi thao tác ở mục này, Submit lịch ĐGTC Offline, thêm <b>Sự Kiện Khác</b> ở khu
    ĐGTC, nhưng không sửa được lịch các công đoạn khác (xem <a href="#phan-quyen">Quyền Truy Cập</a>). Admin và Schedualer
    cũng dùng được cụm nút này.
</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/dgtc-offline.png', 'caption' => 'Đang bật 📦 Ghép cặp: phòng ĐGSC Offline (S63, S65, S64) nằm ngay trên khu ĐGTC liên kết, lịch ĐGTC mang nhãn Offline'])

<h3>Các nút trong cụm 📦 ĐGTC Offline</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 170px">Nút</th><th>Tác dụng</th></tr></thead>
        <tbody>
            <tr><td><b>Ghép cặp</b></td><td>Bật / tắt chế độ chỉ hiện <b>phòng ĐGSC Offline</b>, mỗi phòng nằm ngay trên các
                <b>khu ĐGTC liên kết</b> với nó (các phòng dùng chung khu ĐGTC gom thành một nhóm, vd
                <i>📦 01 · S63, S64 → SP2-KV15, SP2-KV16</i>). Phòng ĐGSC Offline chưa liên kết khu ĐGTC nào <b>không hiện</b> khi
                bật Ghép cặp (lô của các phòng đó vẫn chọn được trên lịch thường để gợi ý).
                Khi bật, nút hiện các số đếm:
                <ul style="margin: 4px 0 0 18px; padding: 0">
                    <li>ô tròn = số lô <b>chưa xếp ĐGTC</b>; biểu tượng <i class="far fa-check-square"></i> trong nút chọn nhanh mọi
                        lô ĐGSC đang hiện còn ĐGTC chưa xếp (không chọn lô thiếu định mức);</li>
                    <li><b>⚠ n</b> (vàng) = số lô ĐGTC bị tự đẩy lùi hoặc đang bắt đầu trước khi ĐGSC xong - cần xem lại;</li>
                    <li><b>⛔ n</b> (đỏ) = số lô <b>thiếu định mức ĐGTC</b> (xem bên dưới).</li>
                </ul>
                Nhóm quyền Offline SP Scheduler (không kèm nhóm cân) mở trang là đã bật sẵn.</td></tr>
            <tr><td><b>Gợi ý ĐGTC</b></td><td>Chỉ hiện khi đang chọn lô <b>ĐGSC ở phòng Offline</b> (hoặc khối ĐGTC Offline / khối
                nháp). Chọn khối ĐGTC Online hay ĐGSC ở phòng Online thì không được đếm. Ô tròn trên nút là số lô hợp lệ đang
                chọn. Bấm để phần mềm đặt <b>khối ĐGTC nháp</b> lên lịch (xem các bước bên dưới).</td></tr>
        </tbody>
    </table>
</div>

<h3>Nhãn trên lịch</h3>
<ul>
    <li>Khi bật <b>Ghép cặp</b>, lô ĐGSC Offline còn ĐGTC chưa xếp có huy hiệu <b>📦</b>
        <span class="ug-swatch" style="background:#ea580c"></span> <b>cam</b>; lô đã có khối ĐGTC nháp thì huy hiệu
        <span class="ug-swatch" style="background:#7c3aed"></span> <b>tím</b>; lô <b>thiếu định mức ĐGTC</b> thì huy hiệu
        <span class="ug-swatch" style="background:#dc2626"></span> <b>đỏ</b>.</li>
    <li>Nhãn treo <b>📦 ĐGTC thiếu định mức</b> trên lô ĐGSC: không khu ĐGTC nào xếp được ĐGTC của lô vì chưa có định mức.
        Nhãn <b>⛔ Khu thiếu định mức</b> trên lô ĐGTC đã xếp: khu đang đặt lô chưa có định mức ĐGTC của thành phẩm.</li>
    <li>Lịch ĐGTC Offline đã xếp có nhãn treo <b>📦 Offline</b>. Rê chuột lên nhãn để xem phòng ĐGSC và giờ ĐGSC xong.</li>
    <li>Nhãn <b>⚠ Bị đẩy lùi</b>: ĐGSC bị dời trễ nên phần mềm đã tự đẩy lùi ĐGTC (xem bên dưới). Người lập lịch xem lại; kéo
        thả hoặc sửa ĐGTC đó rồi lưu thì nhãn mất.</li>
</ul>

<h3>Các bước gợi ý ĐGTC</h3>
<ol class="ug-steps">
    <li>Chọn lô cần xếp ĐGTC: bấm các lô <b>ĐGSC</b> ở phòng Offline trên lịch (dễ nhất khi bật <b>Ghép cặp</b>), bấm
        <i class="far fa-check-square"></i> trong nút Ghép cặp. Chỉ lô ĐGSC ở phòng <b>Offline</b> (có huy hiệu 📦 khi bật
        Ghép cặp) mới được tính.</li>
    <li>Bấm <b>Gợi ý ĐGTC (n)</b>. Phần mềm đặt các <b>khối ĐGTC nháp</b> lên lịch: màu
        <span class="ug-swatch" style="background:#7c3aed"></span> <b>tím</b>, tên có dấu ✎, kèm lịch vệ sinh ngay sau.
        Thông báo cho biết số khối, số lô nối chiến dịch và giờ khối sớm nhất; khối nằm ngoài khung đang xem thì bấm
        <b>Xem khối nháp</b> để lịch chuyển tới đó.</li>
    <li>Khối nháp <b>chỉ có trên màn hình</b>, được đếm vào <b>Thay đổi chưa lưu</b>. Kéo thả để đổi khu / giờ: chỉ thả được
        vào <b>khu liên kết</b> với phòng ĐGSC và không sớm hơn lúc ĐGSC xong.</li>
    <li>Bấm <span class="ug-emoji">💾</span> (hoặc <span class="ug-key">Ctrl</span> + <span class="ug-key">S</span>) để lưu cùng
        các thay đổi khác. Lịch ĐGTC mới ở trạng thái <b>chưa submit</b>; kiểm tra xong bấm 📤 Submit. Bấm ✕ ở
        <b>Thay đổi chưa lưu</b> để bỏ toàn bộ khối nháp.</li>
    <li>Muốn gợi ý lại một khối nháp: chọn khối đó rồi bấm <b>Gợi ý ĐGTC</b>. Gợi ý thêm khi còn nháp thì khối mới không
        chồng giờ lên nháp đang có.</li>
</ol>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/schedual/dgtc-offline-goi-y.png', 'caption' => 'Khối ĐGTC nháp (tím, dấu ✎) ở khu SP2-KV16; lô ĐGSC đã có nháp mang huy hiệu 📦 tím'])

<h3>Phần mềm chọn khu và giờ thế nào</h3>
<ul>
    <li><b>Khu:</b> các khu ĐGTC <b>liên kết</b> với phòng ĐGSC (Dữ Liệu Gốc › Phòng Sản Xuất, nút 🔗). Phòng chưa liên kết thì
        xét mọi khu ĐGTC của phân xưởng có định mức ĐGTC cho thành phẩm. Khu chưa có định mức ĐGTC của thành phẩm thì bỏ qua.</li>
    <li><b>Giờ:</b> giờ trống <b>sớm nhất</b> sau khi ĐGSC xong (và không sớm hơn lúc này), trong ca làm việc của khu, không
        chạm ngày nghỉ, không chồng lịch khác (kể cả khối nháp đang có). Giờ bắt đầu làm tròn lên bước 15 phút. Lô có ĐGSC
        xong sớm được xếp trước.</li>
    <li><b>Nối chiến dịch:</b> lô cùng thành phẩm với lô vừa gợi ý ngay trước nó trong cùng khu thì nối liền sau: lô trước vệ
        sinh cấp I, lô sau không tính thời gian chuẩn bị. Lô đứng riêng: chuẩn bị + sản xuất, vệ sinh cấp II.</li>
</ul>

<h3>Lô không được gợi ý</h3>
<p>Liệt kê trong thông báo sau khi gợi ý (bấm <i>n lô không gợi ý</i> để mở) kèm lý do:</p>
<ul>
    <li>ĐGTC đã có lịch: ghi rõ <i>"đã có lịch ĐGTC ở &lt;khu&gt; từ … đến …"</i> (lịch có thể nằm ngoài khung đang xem; kéo
        thả khối đó để đổi giờ / khu), hoặc đã Nhận phòng / hoàn thành.</li>
    <li>ĐGSC chưa có lịch.</li>
    <li>Lô chọn không thuộc phạm vi ĐGTC Offline, vd <i>"ĐGTC Online theo ĐGSC S84: xếp cùng giờ với ĐGSC…"</i>, phòng ĐGSC là
        Online, sản phẩm chỉ có ĐGTC.</li>
    <li><b>Thiếu định mức ĐGTC</b>: phòng ĐGSC chưa liên kết khu ĐGTC và chưa có định mức; hoặc các khu liên kết chưa có định
        mức ĐGTC của thành phẩm. Các lô này đứng <b>đầu danh sách, chữ đỏ</b>, danh sách luôn mở sẵn và nhắc khai báo ở
        <i>Định Mức › Sản Xuất, công đoạn Đóng Gói Thứ Cấp</i>.</li>
    <li>Không tìm được giờ trống trong 120 ngày tới.</li>
</ul>

<h3>ĐGSC Offline bị dời trễ: ĐGTC tự đẩy lùi</h3>
<p>
    Khi lịch ĐGSC Offline bị dời trễ (kéo thả, Sửa nhanh, thả lại từ danh sách KHSX, sắp lịch tự động) làm ĐGTC <b>đã có lịch</b>
    bắt đầu trước khi ĐGSC xong, phần mềm <b>tự đẩy lùi</b> ĐGTC tới giờ trống đầu tiên sau lúc ĐGSC xong, ở khu đang ở hoặc
    khu liên kết khác có định mức (lấy khu trống sớm hơn). ĐGTC giữ nguyên thời lượng, không chồng lô khác, chỉ dời trễ (ĐGSC dời sớm thì
    ĐGTC không kéo sớm theo). ĐGTC đã Nhận phòng thì không dời.
</p>
<ul>
    <li>Lịch ĐGTC bị đẩy về trạng thái <b>chưa submit</b> và mang nhãn <b>⚠ Bị đẩy lùi</b>.</li>
    <li>Hộp thông báo sau khi lưu hoặc sau sắp lịch tự động có dòng <i>... ĐGTC tự đẩy lùi tới HH:mm dd/mm ở &lt;khu&gt; (ĐGSC
        &lt;phòng&gt; xong lúc ...) - người sắp lịch ĐGTC xem lại</i>.</li>
</ul>

<p>
    Kéo / lưu một lịch ĐGTC Offline sang <b>khu thiếu định mức</b> bị từ chối kèm lý do. Tự đẩy lùi cũng chỉ đẩy sang khu có
    định mức.
</p>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Lúc bấm <span class="ug-emoji">💾</span>, phần mềm kiểm tra lại từng khối nháp: khu còn trống (người khác có thể vừa xếp
        lịch chen vào), khu liên kết với phòng ĐGSC, không bắt đầu trước khi ĐGSC xong. Khối không đạt <b>không được ghi</b>
        và được liệt kê trong thông báo kết quả: bấm <b>Gợi ý ĐGTC</b> lại.</div>
</div>
