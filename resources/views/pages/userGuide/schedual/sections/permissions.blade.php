@include('pages.userGuide.shared.permissionSection')

<h3>Ai sửa được Lịch Sản Xuất Chart</h3>
<p>
    Mọi tài khoản thấy menu <b>Lịch Sản Xuất</b> đều xem được biểu đồ. Sửa lịch (kéo thả, xoá, lưu, sắp lịch tự động, thả
    lô từ danh sách KHSX, Submit) không dùng quyền tick ở Nhóm Phân Quyền mà xét <b>tên nhóm quyền</b> (trong mọi nhóm được gán) và phân xưởng:
</p>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr><th style="width: 260px">Tài khoản</th><th>Được làm gì trên Lịch Sản Xuất Chart</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>Có nhóm quyền <b>Admin</b></td>
                <td>Sửa lịch, sắp lịch tự động và <a href="#sap-lich-can">gợi ý lịch cân</a> ở <b>mọi phân xưởng</b> (như BOD): đổi
                    phân xưởng bằng menu chọn phân xưởng (PXV1, PXV2...) rồi thao tác bình thường. Admin cũng thấy lịch Bảo Trì
                    <b>chưa Submit</b> của phân xưởng đang xem.</td>
            </tr>
            <tr>
                <td>Có nhóm quyền <b>Schedualer</b></td>
                <td>Sửa lịch, sắp lịch tự động và <a href="#sap-lich-can">gợi ý lịch cân</a>, <b>chỉ khi phân xưởng đang chọn trùng phòng ban của tài khoản</b>.
                    Chuyển sang phân xưởng khác thì chỉ xem.</td>
            </tr>
            <tr>
                <td>Có nhóm quyền <b>Weighing Scheduler</b> (Người Lập Lịch Cân - sắp lịch trung tâm cân), không có Admin / Schedualer</td>
                <td>Chỉ sắp lịch <b>công đoạn cân</b> và <b>Sự Kiện Khác ở phòng cân</b>, cùng điều kiện phân xưởng như Schedualer:
                    <ul style="margin: 4px 0 0 18px; padding: 0">
                        <li>Thả lô cân từ danh sách KHSX, kéo thả / kéo dài, sửa nhanh <span class="ug-emoji">✏️</span>, xoá <span class="ug-emoji">🚫</span>,
                            lưu <span class="ug-emoji">💾</span> và <a href="#sap-lich-can">gợi ý lịch cân</a> - chỉ với lịch cân, chỉ vào phòng cân.
                            Lịch các công đoạn khác không kéo được; chọn lẫn lịch khác rồi kéo / xoá thì phần mềm báo và không làm.</li>
                        <li><b>9. Sự Kiện Khác</b> (rây nguyên liệu, vệ sinh cấp phát...): tạo ở <a href="#danh-sach-khsx">danh sách KHSX</a>,
                            thả vào phòng cân, kéo / sửa / xoá lịch như lô cân. Sự kiện đang nằm ở phòng công đoạn khác vẫn bị khoá.
                            Nút <i class="fas fa-trash"></i> chỉ xoá được sự kiện <b>chưa xếp lịch và do chính mình tạo</b>.</li>
                        <li>Bấm <span class="ug-emoji">📤</span> <b>Submit</b> chỉ submit <b>lịch cân và Sự Kiện Khác ở phòng cân</b>; lịch khác giữ nguyên chưa submit,
                            chờ Schedualer submit. Phần kiểm tra trước khi Submit chỉ xét các lịch này, không xét chính sách sản lượng.</li>
                        <li>Không có nút tịnh tiến <span class="ug-emoji">🔀</span> (dời cả công đoạn sau), sắp lịch tự động <span class="ug-emoji">🤖</span>,
                            xoá hàng loạt <span class="ug-emoji">🗑️</span>, chấp nhận biệt trữ <span class="ug-emoji">✅</span>, thẩm định / cấp vệ sinh
                            <span class="ug-emoji">🚿 🆚</span>. Các thao tác khác của danh sách KHSX (thứ tự, chiến dịch, không sắp...) bị từ chối.</li>
                    </ul>
                </td>
            </tr>
            <tr>
                <td>Có nhóm quyền <b>Offline SP Scheduler</b> (Người Lập Lịch ĐGTC Offline), không có Admin / Schedualer</td>
                <td>Chỉ sắp lịch <b>ĐGTC Offline</b> (ĐGTC của lô có ĐGSC ở phòng Offline) và <b>Sự Kiện Khác ở khu ĐGTC</b>, cùng
                    điều kiện phân xưởng như Schedualer:
                    <ul style="margin: 4px 0 0 18px; padding: 0">
                        <li>Thả lô ĐGTC Offline từ danh sách KHSX (nhãn <i>Offline</i>), kéo thả / kéo dài, sửa nhanh <span class="ug-emoji">✏️</span>,
                            xoá <span class="ug-emoji">🚫</span>, lưu <span class="ug-emoji">💾</span> và <a href="#dgtc-offline">Gợi ý ĐGTC</a> - chỉ vào
                            <b>khu ĐGTC liên kết</b> với phòng ĐGSC của lô, không bắt đầu trước khi ĐGSC xong. Lịch các công đoạn khác
                            (kể cả ĐGTC Online) không kéo được.</li>
                        <li><b>9. Sự Kiện Khác</b>: tạo ở danh sách KHSX, thả vào khu ĐGTC; nút <i class="fas fa-trash"></i> chỉ xoá được
                            sự kiện <b>chưa xếp lịch và do chính mình tạo</b>.</li>
                        <li><span class="ug-emoji">📤</span> <b>Submit</b> chỉ submit <b>lịch ĐGTC Offline và Sự Kiện Khác ở khu ĐGTC</b>;
                            lịch khác giữ nguyên chưa submit.</li>
                        <li>Nút <b>Khóa TTSX ĐGTC</b> chỉ khoá Nhận / Trả phòng ở <b>các khu ĐGTC</b> của phân xưởng.</li>
                        <li>Không có các nút tịnh tiến, sắp lịch tự động, xoá hàng loạt, chấp nhận biệt trữ, thẩm định / cấp vệ sinh
                            (như Weighing Scheduler); không thấy cụm <b>⚖ Sắp lịch cân</b>. Cụm <b>📦 ĐGTC Offline</b> bật sẵn
                            <b>Ghép cặp</b> khi mở trang.</li>
                    </ul>
                </td>
            </tr>
            <tr>
                <td>Tài khoản thuộc phòng ban <b>BOD</b></td>
                <td>Sửa lịch ở mọi phân xưởng.</td>
            </tr>
            <tr>
                <td>Các tài khoản khác</td>
                <td>Chỉ xem. Các nút sửa lịch (<span class="ug-emoji">🤖 🗑️ 💾 🚫</span>...) bấm vào không có tác dụng.
                    Vẫn bật được nút <b>⚖ Lô cần cân</b> để xem lô cần chuẩn bị cân, <b>📦 Ghép cặp</b> để xem
                    lô ĐGTC Offline; nút <b>Gợi ý lịch cân</b> và <b>Gợi ý ĐGTC</b> không hiện.</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="ug-callout">
    <i class="fas fa-layer-group"></i>
    <div>
        <b>Tài khoản mang nhiều nhóm quyền</b> có quyền của tất cả các nhóm:
        <ul class="mb-0 mt-1">
            <li>Có <b>Admin</b> hoặc <b>Schedualer</b> thì sắp lịch đầy đủ, gán kèm Weighing / Offline SP Scheduler cũng không bị giới hạn.</li>
            <li>Có cả <b>Weighing Scheduler</b> và <b>Offline SP Scheduler</b>: sắp được lịch cân, lịch ĐGTC Offline và Sự Kiện Khác ở
                phòng cân / khu ĐGTC; thấy cả hai cụm <b>⚖ Sắp lịch cân</b> và <b>📦 ĐGTC Offline</b>; Khóa TTSX khóa cả phòng cân và
                khu ĐGTC; Submit chỉ submit các lịch đó (hộp thoại ghi <i>lịch cân và ĐGTC Offline</i>).</li>
            <li>Leader / Viewer... gán kèm một nhóm giới hạn: xem như Leader (thấy lịch chưa Submit...) và sắp lịch trong phạm vi
                nhóm giới hạn.</li>
        </ul>
        Đổi nhóm quyền có hiệu lực từ lần mở lại trang kế tiếp, không cần đăng nhập lại.
    </div>
</div>

<div class="ug-callout is-warn">
    <i class="fas fa-lock"></i>
    <div>
        <b>Một phân xưởng chỉ một người sắp lịch tự động tại một thời điểm.</b> Nếu người khác đang chạy, phần mềm báo
        <i>Đang sắp lịch</i> và không chạy lần thứ hai. Khi sắp lịch thủ công, phần mềm còn tự bật <b>Khóa TTSX</b>
        (khoá Nhận / Trả phòng của trang Thực Thi Sản Xuất; hiện áp dụng cho PXV1) - xem <a href="#chinh-lich-tay">Chỉnh lịch trên Gantt</a>.
    </div>
</div>
