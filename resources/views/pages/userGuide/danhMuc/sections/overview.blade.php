<p>
    Nhóm <b>Danh Mục</b> khai báo sản phẩm theo đúng cấp sản xuất: <b>Bán Thành Phẩm</b> (BTP, mã BMR - từ cân tới bao phim)
    và <b>Thành Phẩm</b> (TP, mã BPR - đóng gói theo thị trường, qui cách). Một BTP có thể có nhiều TP. Kế hoạch sản xuất,
    định mức và lịch đều chọn lại các mã ở đây.
</p>

<div class="ug-flow">
    <div class="ug-flow-step"><span class="ug-flow-no">1</span><b>Dữ Liệu Gốc</b>Tên sản phẩm, dạng bào chế, đơn vị, thị trường, qui cách.</div>
    <div class="ug-flow-step"><span class="ug-flow-no">2</span><b>Bán Thành Phẩm</b>Mã BTP, cỡ lô, công đoạn và thời gian biệt trữ.
        Phân loại sản phẩm tự tính theo nhóm khai báo ở <a href="#api">API (Hoạt Chất)</a>.</div>
    <div class="ug-flow-step"><span class="ug-flow-no">3</span><b>Thành Phẩm</b>Mã TP gắn với một mã BTP, thị trường, qui cách.</div>
    <div class="ug-flow-step"><span class="ug-flow-no">4</span><b>Định Mức</b>Phòng và thời gian sản xuất từng công đoạn.</div>
</div>

<div class="ug-callout mt-3">
    <i class="fas fa-plug"></i>
    <div>Công thức (nguyên liệu, bao bì) và version ấn bản được đọc trực tiếp từ hệ thống <b>MMS</b>. MMS mất kết nối thì các
        phần công thức báo lỗi, phần còn lại vẫn dùng được.</div>
</div>
