<p>
    Chạy xong, biểu đồ tự tải lại. Tuỳ kết quả, phần mềm hiện một trong các thông báo sau:
</p>

<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr><th style="width: 260px">Thông báo</th><th>Ý nghĩa và việc cần làm</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>Hoàn Thành Sắp Lịch <small class="text-muted">(tự đóng)</small></td>
                <td>Xếp xong, không lô nào vi phạm Ngày HH NL chính / HH BB, không lịch BT-HC-TI nào phải dời.</td>
            </tr>
            <tr>
                <td>Còn lô vi phạm hạn NL/BB</td>
                <td>Danh sách lô vẫn bắt đầu sau hạn sau khi đã sắp lại: số lô, hạn, ngày bắt đầu PC / ĐG. Dòng ghi
                    <i>"không thể đáp ứng"</i> là hạn sớm hơn ngày sớm nhất lô được chạy - cần xem lại ngày NL/BB hoặc kế
                    hoạch. Các lô còn lại có thể chỉnh tay (đổi phòng, đẩy lô khác ra sau).</td>
            </tr>
            <tr>
                <td>Lịch BT-HC-TI bị chiến dịch xếp đè / trễ hạn BT</td>
                <td>Mỗi dòng: phòng, lịch, giờ cũ → giờ mới (<i>dời sớm để kịp hạn</i> nếu dời về trước). Dòng đỏ
                    <i>trễ hạn BT, không còn khe trống kịp hạn</i> cần người lập lịch xếp lại tay.</td>
            </tr>
            <tr>
                <td>Hộp cảnh báo <i>ĐGTC Online</i> có dòng <i>ĐGTC tự đẩy lùi</i></td>
                <td>ĐGSC phòng Offline vừa được xếp trễ hơn ĐGTC đã có lịch, nên ĐGTC tự đẩy lùi ra sau lúc ĐGSC xong. Mỗi dòng: lô,
                    giờ và khu mới, giờ ĐGSC xong. Lịch đó mang nhãn <b>⚠ Bị đẩy lùi</b>, người lập lịch ĐGTC xem lại (xem
                    <a href="#dgtc-offline">Sắp lịch ĐGTC Offline</a>).</td>
            </tr>
            <tr>
                <td>Kết quả kiểm soát tồn BTP</td>
                <td>Khi có nhập Max: xem <a href="#ket-qua-ton-btp">Ràng buộc, kết quả &amp; giới hạn</a>.</td>
            </tr>
            <tr>
                <td>Đang sắp lịch</td>
                <td>Người khác đang chạy sắp lịch tự động cho phân xưởng này. Chờ họ chạy xong rồi thử lại.</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="ug-callout">
    <i class="fas fa-balance-scale"></i>
    <div>Sắp lịch tự động chỉ xếp công đoạn cân khi chọn bước <b>CNL</b>. Chạy tới PC / BP / ĐG xong, bật
        <b>⚖ Lô cần cân</b> để thấy các lô chưa có lịch cân rồi dùng <a href="#sap-lich-can">Gợi ý lịch cân</a>.</div>
</div>

<h3>Sao lưu và khôi phục</h3>
<ol class="ug-steps">
    <li>Trước khi chạy: mở <span class="ug-emoji">🤖</span>, khối ③, bấm <b>Tạo bản sao lưu</b>. Mã sao lưu mới được thêm
        và chọn sẵn trong danh sách.</li>
    <li>Kết quả không như ý: mở lại <span class="ug-emoji">🤖</span>, chọn mã ở <b>Sao lưu / Khôi phục lịch</b>, bấm
        <b>Khôi phục</b>, xác nhận. Lịch (giờ, phòng, thứ tự, chiến dịch) các lô <b>chưa Nhận phòng</b>, chưa hoàn thành của phân
        xưởng trở về đúng lúc sao lưu.</li>
    <li>Kiểm soát tồn BTP tự tạo bản sao lưu trước khi lùi lô; mã này hiện trong thông báo kết quả để khôi phục khi cần.</li>
</ol>

<h4>Khôi phục với các phòng đang chạy</h4>
<ul>
    <li>Lô <b>đã Nhận phòng</b> (đang chạy) <b>giữ nguyên</b> lịch hiện tại, không bị đưa về giờ cũ.</li>
    <li>Bản sao lưu mang giờ cũ nên có thể có lô đè lên phòng đang mở. Khi công tắc <a href="#tinh-tuyen-lich">tịnh tuyến</a> của
        phân xưởng đang bật, phần mềm <b>đẩy lui ngay</b> các lô đó ra sau giờ dự kiến trả phòng (như lượt quét mỗi giờ).</li>
    <li>Thông báo <b>Khôi phục thành công</b> ghi: <i>Đã đổi lịch n lô</i>, <i>Giữ nguyên n lô đã Nhận phòng</i>, <i>Đẩy lui n lô
        ở m phòng đang mở</i>. Hộp màu vàng <i>Còn n phòng đang mở chưa xếp lại…</i>: lệnh quét tự động làm nốt trong khoảng
        <b>15 phút</b>.</li>
    <li>Đang có Nhận / Trả phòng hoặc lượt quét dời lịch thì khôi phục chờ tối đa 20 giây; quá thì báo <i>Khôi phục thất bại</i>
        kèm lý do đang bận, lịch chưa thay đổi gì, bấm lại.</li>
    <li>Mỗi lô bị đổi ghi vào <a href="#lich-su-thay-doi">Lịch Sử Thay Đổi Lịch</a> với lý do <i>Khôi phục bản sao lưu &lt;mã&gt;</i>,
        lần khôi phục ghi một dòng vào Audit Trail. Lô Lead đã xác nhận ở <a href="#lich-tuan">Lịch Sản Xuất Tuần</a> bị gỡ xác
        nhận, Lead xác nhận lại.</li>
</ul>

<div class="ug-callout is-danger">
    <i class="fas fa-exclamation-circle"></i>
    <div>Khôi phục đưa <b>toàn bộ</b> lịch chưa Nhận phòng của phân xưởng về lúc sao lưu: các chỉnh tay làm sau lúc đó cũng mất.
        Chỉ khôi phục ngay sau lần chạy cần huỷ.</div>
</div>
