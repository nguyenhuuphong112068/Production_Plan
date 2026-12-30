# Lịch sử phiên bản – Nguyên lý Sắp lịch tự động và Kiểm soát tồn BTP

Mục mới nhất ở trên cùng.

## v1.19 – 29/12/2026

Thư mục: `nguyen-ly/v1.19_2026-12-29/` (`.md`, `.docx`, `.pdf`)

**In Bao Bì: lô chia thị trường và lô hết chỗ trong khung** (user 29/12/2026):

- 1.4 khung In Bao Bì → ĐGSC: lô chia thị trường chung một lịch in với lô chính, in trọn lô, tính theo ĐGSC sớm nhất trong nhóm; chỉ xoá lịch in khi cả nhóm không còn lịch ĐGSC.
- Hết chỗ trong khung 1 – 7 ngày thì xếp sớm hơn 7 ngày, gần ĐGSC nhất có thể (trước đây chỉ cảnh báo). Chỉ còn cảnh báo khi không có chỗ nào in xong trước ĐGSC 1 ngày hoặc chưa có định mức.
- Bản Word v1.18 không có chỗ nào người dùng sửa tay khác file `.md` (đã so nội dung).

## v1.18 – 29/12/2026

Thư mục: `nguyen-ly/v1.18_2026-12-29/` (`.md`, `.docx`, `.pdf`)

**Gợi ý ĐGTC Offline cho lô ĐGSC đang thực thi / chờ xác nhận hoàn thành** (user 29/12/2026):

- 1.4 khung ĐGSC → ĐGTC, mục *Gợi ý lịch ĐGTC Offline*: chọn được cả lô ĐGSC đang thực thi (đã Nhận phòng) và chờ xác nhận hoàn thành (đã Trả phòng). Giờ ĐGSC kết thúc: lô chờ xác nhận = giờ Trả phòng; lô đang thực thi = Nhận phòng + thời lượng theo lịch, đã qua thì lấy hiện tại.
- Bản Word v1.17 không có chỗ nào người dùng sửa tay khác file `.md` (đã so nội dung).

## v1.17 – 28/12/2026

Thư mục: `nguyen-ly/v1.17_2026-12-28/` (`.md`, `.docx`, `.pdf`)

**In Bao Bì – công đoạn phụ trước ĐGSC** (user 28/12/2026):

- Thuật ngữ: thêm **In BB**. 1.1 Dữ liệu đầu vào: thêm sản phẩm đánh dấu In Bao Bì, Phòng in BB và định mức In Bao Bì.
- 1.4 thêm khung **In Bao Bì → ĐGSC**: độc lập Bao phim, mỗi lô in một lần, tổ ĐGSC in; in trước ĐGSC 1 – 7 ngày, ưu tiên 1 ngày; ĐGSC chừa thời gian in; sắp / dời / xoá ĐGSC thì In BB đi theo; không có chỗ thì cảnh báo; in sau ĐGSC thì tô đen.
- 2.4 và 2.5: Kiểm soát tồn BTP xếp lại In Bao Bì theo giờ ĐGSC mới và cảnh báo lô chưa xếp được.
- Bản Word v1.16 không có chỗ nào người dùng sửa tay khác file `.md` (đã so nội dung).

## v1.16 – 15/12/2026

Thư mục: `nguyen-ly/v1.16_2026-12-15/` (`.md`, `.docx`, `.pdf`)

**Ngày nghỉ theo phân xưởng** (user 15/12/2026):

- 1.1 Dữ liệu đầu vào, dòng **Ngày không sắp lịch**: lịch nghỉ công ty trừ những ngày phân xưởng được đánh dấu đi làm (đánh dấu ở Dữ Liệu Gốc › Ngày Làm Việc Ngoại Lệ hoặc ngay trong hộp thoại Sắp Lịch Tự Động); với phân xưởng đó ngày này (kể cả Chủ nhật) được xếp lịch như ngày thường, phân xưởng khác vẫn nghỉ.
- 1.4 bước 3 **Tránh ngày nghỉ**: ngày nghỉ xét theo phân xưởng.
- Bản Word v1.15 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.15 – 15/12/2026

Thư mục: `nguyen-ly/v1.15_2026-12-15/` (`.md`, `.docx`, `.pdf`)

**ĐGTC Offline: chỉ xếp vào khu có định mức ĐGTC** (user 15/12/2026):

- 1.4 khung **ĐGSC → ĐGTC**: thêm ý **Thiếu định mức ĐGTC** – ĐGTC Offline chỉ xếp vào khu đã có định mức ĐGTC của thành phẩm; khu liên kết thiếu định mức không gợi ý, không cho lưu (cả kéo thả); lô không còn khu nào xếp được báo Thiếu định mức trên lịch, kèm khu còn thiếu.
- Ý **ĐGSC Offline bị dời trễ**: tự đẩy lùi chỉ sang khu có định mức ĐGTC của thành phẩm; không khu nào có thì đẩy lùi tại khu đang xếp và cảnh báo.
- Bản Word v1.14 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.14 – 14/12/2026

Thư mục: `nguyen-ly/v1.14_2026-12-14/` (`.md`, `.docx`, `.pdf`)

**ĐGTC Offline: nhóm quyền riêng, gợi ý lịch, tự đẩy lùi theo ĐGSC** (user 14/12/2026):

- 1.4 khung **ĐGSC → ĐGTC**, ý Offline: thêm nhóm quyền **Người lập lịch ĐGTC Offline** (chỉ sắp ĐGTC Offline và sự kiện ở khu ĐGTC).
- Thêm ý **Gợi ý lịch ĐGTC Offline**: khu liên kết trống sớm nhất sau khi ĐGSC xong, theo ca, tránh ngày nghỉ; lô cùng thành phẩm nối liền trong một khu ghép chiến dịch (lô trước VS-I, lô sau không tính chuẩn bị); lịch nháp chỉnh tay rồi lưu; xếp tay chỉ vào khu liên kết, không trước khi ĐGSC xong.
- Thêm ý **ĐGSC Offline bị dời trễ**: ĐGTC Offline đã có lịch tự đẩy lùi tới khe trống đầu tiên sau giờ ĐGSC xong (khu đang ở hoặc khu liên kết khác), giữ thời lượng, không chồng lô khác, chỉ đẩy lùi; đánh dấu Bị đẩy lùi để xem lại.
- Bản Word v1.13 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.13 – 11/12/2026

Thư mục: `nguyen-ly/v1.13_2026-12-11/` (`.md`, `.docx`, `.pdf`)

**Pha chế / Trộn hoàn tất nhiều lần: chỉ xác nhận hoàn thành ở lần chính, 100% cỡ lô** (user 11/12/2026):

- 1.4 khung **Lô khai Pha chế / Trộn hoàn tất nhiều lần**: thêm ý **Xác nhận hoàn thành chỉ ở lần chính** – lần có khối lượng lý thuyết lớn nhất, bằng nhau (Nối tiếp, Song song 1:1) lấy lần sau cùng; xác nhận sản lượng cả lô, giới hạn 105% theo cả lô; các lần còn lại (sự kiện con) không cần xác nhận, Trả phòng là tự hoàn thành (kết thúc sản xuất = giờ trả phòng − thời gian vệ sinh lý thuyết), không ghi sản lượng; Hoàn tác Trả phòng gỡ luôn.
- 2.2 Cách đo tồn: lô khai PC / THT nhiều lần ra khỏi công đoạn ở lần chính, tính đủ cả lô.
- Bản Word v1.12 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.12 – 11/12/2026

Thư mục: `nguyen-ly/v1.12_2026-12-11/` (`.md`, `.docx`, `.pdf`)

**Pha chế / Trộn hoàn tất 2 – 5 lần; Nối tiếp = cả lô qua từng lần; phòng dùng chung PC ⇄ THT** (user 11/12/2026, ví dụ THT1 Trộn đồng nhất S13 → THT2 Cán ép S1 → THT3 S13):

- 1.1 Dữ liệu đầu vào: số lần PC / THT 2 – 5; Song song chia theo tỷ lệ khối lượng, Nối tiếp cả lô đi lần lượt; định mức từng lần chọn được cả phòng của công đoạn kia.
- 1.2 Chiến dịch: gom theo thứ tự lần cho cả THT3.
- 1.4 khung **Lô khai Pha chế / Trộn hoàn tất nhiều lần**: Nối tiếp mỗi lần 100% cỡ lô (Song song vẫn chia tỷ lệ; bỏ ý "khối lượng chia theo tỷ lệ" dùng chung); thêm **Phòng dùng chung** và **Hai lần cùng lô liền nhau trong một phòng** (chỉ vệ sinh cấp I, lần sau được bắt đầu ngay sau VS-I; phòng vẫn nhận lô khác chen vào lúc lô ở phòng khác, có lô chen thì VS-II); gắn phòng PC → THT không áp cho lần THT nối tiếp thứ 2 trở đi; xoá lịch một lần xoá các lần sau nó, xoá theo phòng chỉ từ lần của lô ở phòng đó.
- 2.4: đổi chữ "2 lần" thành "nhiều lần".
- Bản Word v1.11 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.11 – 10/12/2026

Thư mục: `nguyen-ly/v1.11_2026-12-10/` (`.md`, `.docx`, `.pdf`)

**ĐGTC theo ĐGSC: 1 công tắc chung, chỉ Admin** (user 10/12/2026):

- 1.4 khung **ĐGSC → ĐGTC**: bỏ khai từng khu; thay bằng 1 công tắc chung cho cả phân xưởng ở trang Thực Thi Sản Xuất, chỉ Admin thấy / bật / tắt, áp cho mọi khu ĐGTC và mọi phòng ĐGSC Online của phân xưởng (hiện bật PXV1).

## v1.10 – 10/12/2026

Thư mục: `nguyen-ly/v1.10_2026-12-10/` (`.md`, `.docx`, `.pdf`)

**Khu ĐGTC chưa có máy tính bảng Nhận / Trả phòng theo ĐGSC** (user 10/12/2026, chỉ PXV1):

- 1.4 khung **ĐGSC → ĐGTC**: thêm ý khu ĐGTC chưa có máy tính bảng (khai từng khu, bật cho PXV1): lô sản xuất đi theo phòng ĐGSC Online liên kết – Nhận / Trả phòng / Đổi sản phẩm / Hoàn tác ở ĐGSC thì lô ĐGTC ghi cùng giờ; lịch BT / sự kiện của khu vẫn tự nhận; có máy tính bảng thì tắt khai báo. Phân xưởng khác giữ Nhận / Trả phòng riêng.

## v1.9 – 10/12/2026

Thư mục: `nguyen-ly/v1.9_2026-12-10/` (`.md`, `.docx`, `.pdf`)

**Tự dịch lịch giữ ĐGSC Online và ĐGTC liên kết luôn cùng giờ** (user 10/12/2026):

- 1.4 khung **ĐGSC → ĐGTC**: thêm ý tự dịch lịch (Nhận / Trả phòng, quét định kỳ): phòng ĐGSC Online và khu ĐGTC liên kết đi song song, cùng giờ bắt đầu và kết thúc; một bên dời thì bên kia và các lô sau ở cả hai nơi dời theo; Nhận phòng một bên thì bên kia về đúng giờ Nhận phòng (trễ dưới 30 phút chỉ dời bên kia).
- Bản Word v1.8 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.8 – 10/12/2026

Thư mục: `nguyen-ly/v1.8_2026-12-10/` (`.md`, `.docx`, `.pdf`)

**ĐGTC Online xếp cùng giờ ĐGSC khi xếp tay; ĐGTC Offline do người lập lịch sắp riêng** (user 10/12/2026):

- 1.1 Dữ liệu đầu vào: dòng hình thức Online / Offline đổi tác dụng: Online chạy cùng giờ ĐGSC, Offline sắp riêng.
- 1.4 khung **ĐGSC → ĐGTC**: thêm ý xếp tay / dời ĐGSC phòng Online thì ĐGTC cùng giờ bắt đầu và kết thúc, chọn khu đang ở rồi khu trống, mọi khu bận vẫn xếp cùng giờ và báo trùng; Offline: sắp lịch tự động KHÔNG xếp ĐGTC, xếp tay ĐGSC không kéo ĐGTC theo.
- Bản Word v1.7 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.7 – 10/12/2026

Thư mục: `nguyen-ly/v1.7_2026-12-10/` (`.md`, `.docx`, `.pdf`)

**Pha chế / Trộn hoàn tất 2 lần: chọn Song song hoặc Nối tiếp theo từng BTP; cân nhiều lần cùng phòng thì cân liền nhau; khu ĐGTC có Nhận / Trả phòng:**

- 1.1 Dữ liệu đầu vào: dòng Số lần Pha chế / Trộn hoàn tất thêm **cách chạy hai lần: Song song (mặc định) hoặc Nối tiếp**, khai ở Danh mục BTP.
- 1.4 khung **Lô khai Pha chế / Trộn hoàn tất 2 lần** viết lại: Song song (hai lần chạy cùng lúc được, công đoạn kế tiếp chờ lần xong muộn nhất) / Nối tiếp (lần 2 chờ lần 1, không áp thời gian chờ giữa hai lần); THT luôn chờ mọi lần PC, ĐH luôn chờ mọi lần THT; phòng THT gắn cố định theo phòng PC thì hai lần THT vẫn chạy lần lượt; **cân nhiều lần**: cùng phòng cân liền nhau (giữa hai lần chỉ vệ sinh cấp I), khác phòng cân cùng lúc được; đổi cách chạy áp cho lô đã gửi chưa chạy, không tự xếp lại; xoá lần 1 xoá luôn lần 2 và công đoạn sau.
- 1.4 khung **ĐGSC → ĐGTC**: thêm khu ĐGTC Nhận / Trả phòng như phòng sản xuất khác (bận tới giờ dự kiến kết thúc, lịch tự dịch theo giờ nhận / trả thực tế).
- Thay v1.5: "PC1, PC2 chạy song song; THT1 → THT2 nối tiếp" cố định theo công đoạn → nay theo khai báo, mặc định cả hai Song song.
- Bản Word v1.6 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.6 – 10/12/2026

Thư mục: `nguyen-ly/v1.6_2026-12-10/` (`.md`, `.docx`, `.pdf`)

**Đóng gói tách 2 bước: Đóng gói sơ cấp (ĐGSC) → Đóng gói thứ cấp (ĐGTC)**, mỗi phòng ĐGSC khai hình thức chuyển sang ĐGTC ở Dữ Liệu Gốc > Phòng Sản Xuất (nút liên kết):

- Thuật ngữ: thêm ĐGSC / ĐGTC.
- 1.1 Dữ liệu đầu vào: thêm dòng **Khu ĐGTC nhận hàng từ mỗi phòng ĐGSC và hình thức Online / Offline**.
- 1.4 thêm khung **ĐGSC → ĐGTC**: ĐGTC chỉ xếp vào khu liên kết; Online (mặc định) chạy song song, ĐGTC bắt đầu cùng ĐGSC (chiến dịch: từng lô cùng lô ĐGSC tương ứng); Offline chờ ĐGSC xong; không áp thời gian chờ giữa hai bước; sản phẩm chỉ ĐGTC xếp như công đoạn thường; xếp tay cũng theo quy tắc này, lịch báo lỗi khi vi phạm.
- Sơ đồ dòng chảy và Phần 2 (Kiểm soát tồn BTP) không đổi: nhóm Chờ Đóng gói đo theo ĐGSC.
- Bản Word v1.5 không có chỗ nào người dùng sửa tay khác file `.md` (cùng giờ tạo).

## v1.5 – 08/12/2026

Thư mục: `nguyen-ly/v1.5_2026-12-08/` (`.md`, `.docx`, `.pdf`)

**Pha chế và Trộn hoàn tất tách 2 lần** (PC1 – PC2, THT1 – THT2), khai ở Danh mục BTP bằng ô "PC 2 lần" / "THT 2 lần" kèm tỷ lệ khối lượng (vd 1:1, 3:1):

- 1.1 Dữ liệu đầu vào: thêm dòng **Số lần Pha chế / Trộn hoàn tất**; mỗi lần là một lịch riêng, định mức (phòng, thời gian) riêng.
- 1.2 Chiến dịch: chỉ gom chung các lần cùng thứ tự (PC1 với PC1, PC2 với PC2, THT1 với THT1…).
- 1.4 thêm khung **Lô khai Pha chế / Trộn hoàn tất 2 lần**: PC1, PC2 chạy song song; THT chờ lần PC kết thúc muộn nhất; THT1 → THT2 nối tiếp, công đoạn sau chờ THT cuối; mọi lần cân xong trước lần PC đầu tiên; khối lượng lý thuyết chia theo tỷ lệ.
- 2.4 Lô không động tới: Kiểm soát tồn BTP không dời lô khai PC / THT 2 lần (giữ lịch do Sắp lịch tự động xếp).
- Bản Word v1.4 không có chỗ nào người dùng sửa tay khác file `.md`.

## Ghi chú 08/12/2026 (không ra bản mới)

**Cân nguyên liệu nhiều lần:** sản phẩm có thể khai cân NL cho Pha Chế nhiều lần (ví dụ 2 lần, hoặc theo tỷ lệ khối lượng 3:1).
Mỗi lần cân là một lịch cân riêng, có tên riêng (ví dụ Cân NL PC1, Cân NL PC2) và **định mức thời gian / phòng riêng**. Khi sắp
lịch tự động công đoạn Cân, mỗi lần cân được xếp theo định mức của chính nó, các lô chỉ được cân chung khi cùng lần cân. Mọi lần
cân đều phải xong trước **mẻ Pha Chế đầu tiên** (lô không có Pha Chế thì Trộn Hoàn Tất). Tài liệu v1.4 không mô tả công đoạn cân
nên không đổi.

## Ghi chú 25/11/2026 (không ra bản mới)

Thời gian của **một khối cân chung nhiều lô** khi sắp lịch tự động công đoạn Cân được tính lại cho khớp nút Gợi ý lịch cân trên Gantt:
thời gian chuẩn bị + thời gian sản xuất × (1 + (Hệ số chiến dịch − 1) × (số lô − 1)). Lô đầu mất trọn thời gian sản xuất, mỗi lô
cân chung thêm (Hệ số − 1) × thời gian sản xuất. Trước đây nhân với số lô, nên khối 1 lô dài hơn lô cân riêng. Tài liệu v1.4 không
mô tả công thức thời gian cân nên không đổi.

## v1.4 – 07/11/2026

Thư mục: `nguyen-ly/v1.4_2026-11-07/` (`.md`, `.docx`, `.pdf`)

Kiểm soát trùng khuôn Định hình **mở rộng theo loại máy**, không còn cố định cho S23, S24:

- Danh mục Loại máy (nhóm máy) có thêm công đoạn: máy ép vỉ (Đóng gói) và máy Định hình (dập viên, đóng nang). Các máy lắp lẫn khuôn cho nhau dùng chung một mã nhóm.
- Phòng Định hình có khai loại máy thì được kiểm soát trùng khuôn; khuôn Định hình khai các loại máy lắp được, giống khuôn ép vỉ.
- 1.1 Dữ liệu đầu vào: thêm dòng **Loại máy** (của phòng và của khuôn).
- 1.4 bước 2 Tìm khoảng trống: khuôn phải lắp vừa loại máy của phòng (trước đây chỉ áp cho Đóng gói); phòng Định hình áp dụng = phòng có khai loại máy (dữ liệu hiện tại vẫn là S23, S24 – máy IMA Zibo).
- Bản Word v1.3 không có chỗ nào người dùng sửa tay khác file `.md`.

## Ghi chú 06/11/2026 (không ra bản mới)

Danh mục khuôn mẫu (ép vỉ + Định hình) **tách theo phân xưởng**: mỗi phân xưởng chỉ thấy và dùng khuôn của mình, cùng mã khuôn có thể có ở hai phân xưởng. Nguyên lý sắp lịch trong v1.3 không đổi (lô vẫn chỉ được gán khuôn trong định mức của sản phẩm).

## v1.3 – 05/11/2026

Thư mục: `nguyen-ly/v1.3_2026-11-05/` (`.md`, `.docx`, `.pdf`, 9 trang)

Bổ sung nguyên lý **sắp khuôn chống trùng khuôn cho công đoạn Định hình**:

- 1.1 Dữ liệu đầu vào: thêm dòng **Định mức khuôn** (khuôn ép vỉ theo thành phẩm, khuôn Định hình theo BTP, số bộ của mỗi khuôn) dùng để không cho nhiều phòng dùng cùng một khuôn quá số bộ đang có.
- 1.4 bước 2 Tìm khoảng trống: lô cần khuôn (Đóng gói; Định hình ở phòng có kiểm soát khuôn, hiện là S23 và S24) phải có khuôn trong định mức rảnh suốt khoảng chạy, không có thì lùi tới khi có khuôn rảnh; sản phẩm chưa khai báo khuôn vẫn xếp bình thường nhưng lịch báo Thiếu khuôn.
- "Hạn chế xuống khuôn" vẫn chỉ áp cho Đóng gói (người dùng không cần cho Định hình).
- Bản Word v1.2 không có chỗ nào người dùng sửa tay khác file `.md`.

## v1.2 – 10/10/2026

Thư mục: `nguyen-ly/v1.2_2026-10-10/` (`.md`, `.docx`, `.pdf`, 9 trang)

Nguyên lý không đổi. Thay đổi:

- **Giữ lời văn người dùng đã sửa trực tiếp trong bản Word v1.1** (chỉ chữa lỗi gõ: "hang" → "hàng", "sếp" → "xếp", "lượng số lượng" → "số lượng", "phòng sx" → "phòng sản xuất"):
  - Giới thiệu: Sắp lịch tự động xếp sớm nhất "để khai thác tối đa năng lực phòng sản xuất".
  - 1.1: "các công đoạn của sản phẩm chưa có lịch"; bảng dữ liệu: "lô nào gấp hơn (theo ngày cần hàng)".
  - 1.2: chiến dịch gom lô "cùng sản phẩm (cùng mã BTP/TP)".
  - 1.3 nhóm 5, 6: "các sản phẩm cùng nhóm xếp theo ngày cần hàng".
  - 2.2 bảng, Chờ ĐH: "Trộn hoàn tất, hoặc Pha chế của lô không có THT".
  - 2.3: "Công đoạn tiêu thụ (nút cổ chai, có cài đặt số lượng BTP Max)".
- 2.3 thêm mục **Ví dụ minh hoạ theo từng trường hợp**: Chờ Định hình vượt Max, Chờ Bao phim vượt Max, Chờ Đóng gói vượt Max (3 nguồn), lô sắp tới hạn được ép chạy; thêm câu về thứ tự xử lý khi cài nhiều nhóm.
- Bản Word v1.1 trong thư mục `v1.1_2026-10-10/` là bản người dùng đã sửa tay (khác file `.md` cùng thư mục).

## v1.1 – 10/10/2026

Thư mục: `nguyen-ly/v1.1_2026-10-10/` (có `.docx` và `.pdf` để gửi khách hàng)

Nguyên lý không đổi so với v1.0. Thay đổi về trình bày:

- Thêm trang bìa, mục lục tự động, header/footer có số trang "Trang X / Y".
- Đánh số mục (1.1–1.5, 2.1–2.5); Phần 1 và Phần 2 bắt đầu trang mới.
- Thêm bảng **Thuật ngữ viết tắt** (PC, THT, ĐH, BP, ĐG, BTP, NL/BB, HH, BT-HC-TI, Chiến dịch, Max).
- Đoạn giới thiệu và ví dụ minh hoạ đặt trong khung nổi bật; hình được đánh số.
- Thêm bản PDF (có bookmark theo mục).

## v1.0 – 10/10/2026

Thư mục: `nguyen-ly/v1.0_2026-10-10/`
Bản trực tuyến: https://claude.ai/artifact/SZRvWgbQheSqVwHp41KuBw

Bản đầu tiên, mô tả hệ thống tại ngày 10/10/2026:

- Sắp lịch tự động: dữ liệu đầu vào, chiến dịch (xếp nguyên khối, không tách), thứ tự ưu tiên 6 nhóm, cách chọn phòng và giờ bắt đầu (hạn chế xuống khuôn 72 giờ, phòng đang nhận phòng bận tới giờ dự kiến kết thúc).
- Tự kiểm tra sau khi xếp: chen lịch theo Ngày HH NL chính / HH BB (tối đa 3 lần sắp lại); chiến dịch xếp xuyên BT-HC-TI chưa bắt đầu, BT-HC-TI bị đè được dời và kiểm tra hạn BT (HC 0 ngày, hàng tháng +7, loại khác +21).
- Kiểm soát tồn BTP: 3 nhóm chờ (ĐH, BP, ĐG), đo lúc 06:00 trong 30 ngày, nguyên lý ngưng nguồn, 7 ngày NL/BB luôn là hạn cứng, cơ chế an toàn theo vòng (tối đa 10 vòng / 15 phút), kết quả và giới hạn.
