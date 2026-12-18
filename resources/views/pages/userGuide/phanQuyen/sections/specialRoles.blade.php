<p>
    Các nhóm quyền và phòng ban dưới đây được phần mềm kiểm tra <b>theo tên</b>, ngoài các quyền tick ở Nhóm Phân Quyền.
    Phần mềm xét <b>mọi nhóm quyền đang hoạt động</b> được gán cho tài khoản: có nhóm nào trong bảng là có quyền của nhóm đó.
</p>

<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead><tr><th style="width: 260px">Nhóm quyền / phòng ban</th><th>Phần mềm dùng để làm gì</th></tr></thead>
        <tbody>
            <tr><td>Admin</td><td style="font-weight: 400">Sửa Lịch Sản Xuất Chart, sắp lịch tự động ở mọi phân xưởng, Khóa TTSX; bật / tắt công tắc <i>ĐGTC theo ĐGSC Online</i> ở Thực Thi Sản Xuất; tạo / gửi kế hoạch HC-BT và sửa danh mục BT-HC-TI mọi loại; sửa danh sách nhân viên mọi phòng; phân công BT-HC mọi tổ; nút Xong trên Lịch HC-BT; thấy lịch chưa Submit, cột Lý do ở Lịch Sử Thay Đổi Lịch, mã dòng (ID) trên các bảng.</td></tr>
            <tr><td>Schedualer</td><td style="font-weight: 400">Sửa Lịch Sản Xuất Chart, sắp lịch tự động, Submit, Khóa TTSX (cùng phân xưởng); thấy lịch chưa Submit; xem cột Lý do ở Lịch Sử Thay Đổi Lịch; nhận thông báo đề nghị thay đổi KH.</td></tr>
            <tr><td>Weighing Scheduler</td><td style="font-weight: 400">Người lập lịch trung tâm cân: trên Lịch Sản Xuất Chart (cùng phân xưởng) chỉ sắp / sửa / xoá lịch <b>công đoạn cân</b> và <b>Sự Kiện Khác ở phòng cân</b>, Submit chỉ submit các lịch đó; Khóa TTSX chỉ khóa các phòng cân; không sắp lịch tự động, không đổi lịch các công đoạn khác.</td></tr>
            <tr><td>Offline SP Scheduler</td><td style="font-weight: 400">Người lập lịch ĐGTC Offline: trên Lịch Sản Xuất Chart (cùng phân xưởng) chỉ sắp / sửa / xoá lịch <b>ĐGTC của lô có ĐGSC ở phòng Offline</b> (chỉ vào khu ĐGTC liên kết, không trước khi ĐGSC xong) và <b>Sự Kiện Khác ở khu ĐGTC</b>, Submit chỉ submit các lịch đó; Khóa TTSX chỉ khóa các khu ĐGTC; không sắp lịch tự động, không đổi lịch các công đoạn khác.</td></tr>
            <tr><td>Leader</td><td style="font-weight: 400">Thấy lịch chưa Submit; xác nhận lịch ở Lịch Sản Xuất Tuần (PXV1); ở Lịch HC-BT của PXV1 chỉ thấy phòng thuộc tổ mình.</td></tr>
            <tr><td>Executor</td><td style="font-weight: 400">Chỉ vào được trang <b>Ghi Nhận Sản Xuất</b>; mọi màn hình khác tự chuyển về trang này. Giới hạn này chỉ áp khi Executor là nhóm quyền <b>duy nhất</b> của tài khoản; gán kèm nhóm khác thì tài khoản dùng được cả các màn hình của nhóm kia.</td></tr>
            <tr><td>Engineer Manager, Calibration and Maintenance Planning Manager, Calibration and Maintenance Scheduler</td><td style="font-weight: 400">Phạm vi tổ được phân công ở Lịch Công Tác › Bảo trì / Hiệu Chuẩn (xem mục Phân Quyền của tài liệu Lịch Công Tác).</td></tr>
            <tr><td>Phòng ban BOD</td><td style="font-weight: 400">Sửa Lịch Sản Xuất Chart ở mọi phân xưởng; sửa danh mục BT-HC-TI.</td></tr>
            <tr><td>Phòng ban COMP</td><td style="font-weight: 400">Xem cột Lý do ở Lịch Sử Thay Đổi Lịch.</td></tr>
            <tr><td>Phòng ban QA / EN</td><td style="font-weight: 400">QA: tạo / gửi kế hoạch và sửa danh mục <b>Hiệu chuẩn</b>. EN: <b>Bảo trì</b> và <b>Tiện ích</b>.</td></tr>
        </tbody>
    </table>
</div>

<div class="ug-callout is-danger">
    <i class="fas fa-exclamation-circle"></i>
    <div>
        <b>Không đổi tên</b> các nhóm quyền trên ở Nhóm Phân Quyền: đổi tên thì các chức năng kiểm tra theo tên ngừng nhận ra
        nhóm, người dùng mất quyền tương ứng.
    </div>
</div>

<div class="ug-callout is-warn">
    <i class="fas fa-layer-group"></i>
    <div>
        <b>Gán nhiều nhóm quyền cho một tài khoản:</b> tài khoản có <b>toàn bộ quyền của các nhóm</b>, kể cả các quyền theo tên
        nhóm trong bảng trên. Nhóm giới hạn phạm vi (Weighing Scheduler, Offline SP Scheduler, Executor) chỉ giới hạn khi tài
        khoản không có nhóm mạnh hơn:
        <ul class="mb-0 mt-1">
            <li><i>Admin</i> hoặc <i>Schedualer</i> gán kèm Weighing / Offline SP Scheduler: sắp lịch <b>đầy đủ</b>, không bị giới hạn.</li>
            <li><i>Leader</i>, <i>Viewer</i>... gán kèm Weighing / Offline SP Scheduler: xem như Leader, và sắp lịch được trong
                phạm vi của nhóm giới hạn.</li>
            <li>Có cả <i>Weighing Scheduler</i> và <i>Offline SP Scheduler</i>: sắp được cả lịch cân lẫn lịch ĐGTC Offline; Khóa
                TTSX khóa cả phòng cân và khu ĐGTC; Submit ghi <i>Lịch Cân + ĐGTC Offline</i>.</li>
            <li><i>Executor</i> gán kèm nhóm khác: không còn bị giữ ở trang Ghi Nhận Sản Xuất.</li>
        </ul>
        Mọi nhóm đang gán hiện ở góc phải thanh trên cùng (🛡️). Nhóm quyền bị vô hiệu không cấp quyền nào.
    </div>
</div>
