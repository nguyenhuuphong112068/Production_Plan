---
name: Lập Lịch Sản Xuất, Hiệu Chuẩn & Bảo Trì (Schedual)
description: Các tính năng, logic ưu tiên và quy tắc cốt lõi của tính năng sắp lịch Sản Xuất, Hiệu Chuẩn và Bảo Trì. Đọc trước khi sửa SchedualController / FullCalender.jsx / sắp lịch tự động. Mọi thay đổi nguyên lý sắp lịch tự động PHẢI cập nhật skill này và tạo phiên bản mới trong storage/app/schedualer (xem mục 0).
---

# Kỹ Năng Sắp Lịch Sản Xuất & Bảo Trì (Schedual)

Skill này chứa các thông tin tổng hợp về nghiệp vụ, quy tắc ưu tiên và logic lập lịch để tham chiếu khi bảo trì code, đặc biệt tại `SchedualController.php` và `FullCalender.jsx`.

## 0. Quy Tắc Bắt Buộc Khi Thay Đổi Nguyên Lý Sắp Lịch Tự Động

Người dùng (Nguyễn Hữu Phong) yêu cầu từ 10/10/2026: **mỗi khi thay đổi hoặc bổ sung nguyên lý sắp lịch tự động** (thứ tự nhóm, cách chọn phòng, ràng buộc ngày, chiến dịch, BT-HC-TI, plugin Kiểm soát tồn BTP...) thì trong CÙNG lượt làm việc phải:

1. **Cập nhật skill** – skill này (lõi) và/hoặc `.agents/skills/wip-control/SKILL.md` (plugin). Ghi cả quyết định của người dùng và việc KHÔNG được làm lại.
2. **Tạo phiên bản mới của tài liệu Nguyên lý cho khách hàng** trong `storage/app/schedualer/` theo đúng quy trình ở `storage/app/schedualer/README.md`:
   - chép thư mục phiên bản mới nhất `nguyen-ly/v<X.Y>_<YYYY-MM-DD>/` thành thư mục phiên bản mới (MAJOR khi đổi cách làm, MINOR khi bổ sung/làm rõ), không sửa đè bản cũ;
   - sửa file `.md` (viết cho khách hàng: tiếng Việt dễ hiểu, không tên hàm/tên bảng), sửa dòng "Phiên bản … · ngày";
   - xuất Word bằng `python storage/app/schedualer/_tools/md_to_docx.py "<file .md>"`, rồi PDF bằng `powershell -ExecutionPolicy Bypass -File storage/app/schedualer/_tools/docx_to_pdf.ps1 "<file .docx>"` (cần Microsoft Word); mở PDF kiểm tra bố cục;
   - thêm mục ở đầu `storage/app/schedualer/CHANGELOG.md`.
3. **Cập nhật Hướng Dẫn Sử Dụng trong phần mềm** (quy tắc 5 của `common-rules`, từ 05/11/2026): các mục Nguyên lý trong `resources/views/pages/userGuide/schedual/sections/` (`principle`, `inputData`, `campaign`, `priority`, `roomSlot`, `selfCheck`, `result`, `wipControl`, `wipExamples`, `wipResult`) phải khớp bản tài liệu mới; đổi giao diện Gantt / hộp thoại Sắp lịch tự động thì sửa `gantt`, `colors`, `manualEdit`, `autoDialog`, `faq`. Đổi `updated_at` trong `UserGuideController::GUIDES`, chạy `php artisan pms:user-guide-check`. Cách viết: skill `user-guide`.
4. Nếu thay đổi chỉ là sửa lỗi code mà nguyên lý không đổi thì không cần phiên bản mới, nhưng vẫn cập nhật skill nếu skill mô tả sai, và vẫn sửa hướng dẫn nếu người dùng thấy khác.

Bản trực tuyến v1.0 (Claude Docs): https://claude.ai/artifact/SZRvWgbQheSqVwHp41KuBw — nội dung giống `storage/app/schedualer/nguyen-ly/v1.0_2026-10-10/`.

## 1. Mức Độ Ưu Tiên Màu Sắc (Từ Thấp Đến Cao)
Hệ thống sử dụng nhiều logic kiểm tra vi phạm (validation) để cảnh báo người dùng. Khi một sự kiện vi phạm nhiều lỗi cùng lúc, màu nền sẽ lấy theo lỗi có mức ưu tiên cao nhất, các lỗi còn lại sẽ được hiển thị thành các dải màu dọc (violation bars) chạy song song ở cạnh phải.

Thứ tự kiểm tra trong code (phía dưới sẽ ghi đè phía trên để tạo mức ưu tiên cao nhất):
1. **Vệ sinh (Clearning)** - `#e4e405e2` (Vàng tươi): Cảnh báo vi phạm thời gian vệ sinh giữa các lô. Chữ đổi sang đỏ (`#fb0101e2`).
2. **Vi phạm thời gian biệt trữ** - `#bda124ff` (Cam/Nâu): Thời gian chờ giữa 2 công đoạn (ví dụ chờ sấy, chờ kiểm nghiệm) vượt mức cho phép. Chữ đổi sang trắng (`#ffffff`).
3. **Hạn cần hàng (Expected Date)** - `#e54a4aff` (Đỏ nhạt): Lịch dự kiến kết thúc trễ hơn hạn giao hàng hoặc ngày xuất xưởng KCS. Chữ đổi sang trắng (`#ffffff`) để tăng tính tương phản.
4. **Liên kết công đoạn trước sau (Predecessor / Successor)** - `#4d4b4bff` (Xám đen): Lô công đoạn sau bắt đầu trước khi lô công đoạn trước kết thúc (lỗi gối đầu). Chữ đổi sang trắng (`#ffffff`).
5. **Nguyên liệu / Bao bì (Critical Checks)** - `#920000ff` (Đỏ sẫm): Vi phạm nghiêm trọng nhất (chưa đủ nguyên liệu, hết hạn nguyên liệu chính, chưa có bao bì, v.v). Chữ đổi sang trắng (`#ffffff`).

## 2. Các Tính Năng Giao Diện (FullCalendar)
* **Dải màu dọc song song**: Ở `FullCalender.jsx`, các mã màu lỗi còn dư (sau khi đã trừ đi màu nền chính) sẽ được vẽ thành các thanh `div` rộng `4px`, sắp xếp theo chiều ngang (`flex-direction: row`) tại mép phải của hộp sự kiện (`right: 0`, `top: 0`, `bottom: 0`), kèm theo hiệu ứng `box-shadow` để dễ nhận biết. Thiết kế này giúp người quản lý nhìn thấy ngay có bao nhiêu lỗi phụ đang tồn tại song song với lỗi chính.
* **Không che khuất Badge**: Chấm tròn (badge submit) nằm ở góc phải (`top: 2px; right: 2px`) có `z-index: 10`, trong khi thanh vi phạm có `z-index: 1`, đảm bảo thanh cảnh báo nằm trọn 100% chiều cao mà không che khuất badge.

## 3. Logic "Di Chuyển Cả Chiến Dịch" (Campaign Cascade)
Khi người dùng sửa đổi lịch của 1 lô thuộc một "chiến dịch" (Campaign) và tích chọn **"Di chuyển cả chiến dịch"**:
* Backend lấy toàn bộ lô thuộc campaign đó, sắp xếp theo thời gian (`start`).
* Lô được sửa sẽ nhận thời gian mới.
* Các lô tiếp theo sẽ tự động lùi/tiến nối tiếp liên tục (back-to-back) ngay sau lô trước đó, cộng dồn với thời lượng sản xuất và thời gian vệ sinh (nếu có). Tránh tình trạng các lô trong chiến dịch bị dồn cục vào cùng một thời điểm.
* **Chặn vi phạm công đoạn trước - theo TỪNG LÔ** (`update()` trong `SchedualController.php`): khi rải từng lô, nếu lô sắp ghi có thời điểm bắt đầu sớm hơn `pred.end` của **chính lô đó** thì kéo về đúng `pred.end`, chấp nhận hở một khoảng trước lô. Các lô sau vẫn bám sát lô liền trước nếu đã hợp lệ. Trả về `campaign_shift_batches` (số lô bị kéo) và `campaign_shift_minutes` (mức kéo lớn nhất) để frontend báo cho người dùng.

  > ⚠️ **Không** dời cả chiến dịch ra sau chiến dịch công đoạn trước. Lô N của công đoạn sau chỉ phụ thuộc lô N của công đoạn trước, nên đúng nghiệp vụ là ĐH lô 1 chạy ngay khi THT lô 1 xong (song song với THT lô 2), chứ không chờ toàn bộ THT kết thúc.

### 3.1. Tạo Lịch Thủ Công - Thả Nhóm Lô Vào Phòng (`store()`)

Nút "tạo chiến dịch" (`createManualCampain`, `createManualCampainStage`) **chỉ gán `campaign_code`**, không sinh thời gian. Thời gian chỉ xuất hiện khi người dùng thả nhóm lô vào phòng → `store()`.

* Các lô được rải liên tục (back-to-back) từ điểm thả: lô đầu `p_time + m_time`, các lô sau `m_time`, xen vệ sinh C1 và kết bằng C2; giữa các lô có `skipOffTime()` để nhảy ngày nghỉ / phòng bận.
* `manualBatchTimes()` tính trước thời gian của cả nhóm; `predecessorReadyTimes()` lấy `pred.end` của từng lô (bỏ qua công đoạn cân 1, 2 và lô có công đoạn trước chưa xếp).
* **Chặn vi phạm công đoạn trước - theo TỪNG LÔ**: trong lúc rải, lô nào bị lô trước đẩy tới sớm hơn `pred.end` của **chính nó** thì kéo về đúng `pred.end` rồi `skipOffTime()`; các lô sau tiếp tục bám sát lô liền trước. Một lượt duyệt xuôi là đủ, không cần lặp. Trả về `manual_shift_batches` và `manual_shift_minutes` (mức kéo lớn nhất).

  > ⚠️ Cố ý **cho phép hở khoảng trống** giữa các lô. Kéo cả nhóm ra sau toàn bộ công đoạn trước là sai nghiệp vụ: lô N chỉ phụ thuộc lô N của công đoạn trước.
* Thả nhóm lô công đoạn PC (stage 3) còn gán luôn `campaign_code` cho **mọi công đoạn** của các lô đó (`whereIn('plan_master_id', ...)`, không lọc stage).

## 4. Bảo Trì (BT), Hiệu Chuẩn (HC), Tiện Ích (TI)
* Mã công đoạn (`stage_code`) cho toàn bộ nhóm này là `8`.
* Phân loại màu sắc nhận diện: 
  * Bảo trì (mặc định): `#003A4F`
  * Hiệu chuẩn (kết thúc bằng `_HC`): `#9a1b72ff` (Tím đậm)
  * Tiện ích (kết thúc bằng `_TI`): `#830cbfff`
* Cảnh báo tới hạn/quá hạn: Viền cảnh báo được tính toán dưa trên `expected_date` hoặc `min_due` từ backend.
* Khi sắp lịch tự động: chiến dịch xếp xuyên BT-HC-TI chưa bắt đầu, sau đó BT-HC-TI bị đè được dời và kiểm tra hạn BT – xem **mục 6.2**.

---

## 5. Logic Sắp Lịch Sản Xuất Tự Động (Auto-Scheduling)

Toàn bộ logic nằm trong file [SchedualController.php](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php).

### 5.1. Tổng Quan Kiến Trúc

Hệ thống sắp lịch tự động sử dụng thuật toán **Forward Scheduling** (đẩy tiến từ ngày bắt đầu). Điểm vào chính là hàm `scheduleAll()` nhận request từ frontend và điều phối toàn bộ quy trình.

> ⚠️ Các dòng "**Vị trí:** Lxxxx" trong mục 5 là số dòng CŨ (trước 10/2026), file đã dài ~10.000 dòng. Luôn tìm theo tên hàm (`grep -n "function scheduleCampaign"`), đừng tin số dòng. Mục 6 mô tả các cơ chế mới nhất.

#### Bảng Mã Công Đoạn (Stage Code)

| Stage Code | Tên Công Đoạn | Viết Tắt |
|------------|---------------|----------|
| 1          | Cân nguyên liệu (Cân chính) | CNL |
| 2          | Cân nguyên liệu (Cân phụ)   | CNL |
| 3          | Pha chế (Preparation/Compounding) | PC |
| 4          | Trộn hạt / Tạo hạt (Blending/Granulation) | THT |
| 5          | Dập hình / Đóng nang (Forming) | ĐH |
| 6          | Bao phim (Coating) | BP |
| 7          | Đóng gói sơ cấp (Packaging/Blistering) - lô gửi trước 08/12/2026: ĐGSC-ĐGTC gộp | ĐGSC |
| 8          | Bảo trì / Hiệu chuẩn / Tiện ích | BT/HC/TI |
| 9          | Sự Kiện Khác | |
| 10         | Đóng gói thứ cấp (từ 08/12/2026) - đứng NGAY SAU 7 trong dòng chảy, xem 6.5e | ĐGTC |
| 11         | In Bao Bì (từ 28/12/2026) - công đoạn PHỤ trước ĐGSC, không phải công đoạn sau của 10, xem 6.5f | In BB |

---

### 5.2. Hàm Điều Phối Chính: `scheduleAll(Request $request)` 
**Vị trí:** [L4375-L4730](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4375-L4730)

#### Tham Số Đầu Vào (từ Request)

| Tham số | Mô tả | Mặc định |
|---------|-------|----------|
| `selectedDates` | Mảng ngày nghỉ (off days) được chọn | `[]` |
| `work_sunday` | Cho phép làm việc Chủ nhật | `false` |
| `reason` | Lý do lập lịch (ghi log) | `'NA'` |
| `prev_orderBy` | Sắp xếp theo thứ tự công đoạn trước | `false` |
| `start_date` | Ngày bắt đầu lập lịch | Ngày hiện tại, 06:00 |
| `selectedStep` | Công đoạn cuối cùng cần lập lịch (`CNL`, `PC`, `THT`, `ĐH`, `BP`, `ĐG`) | `'ĐG'` |
| `runType` | Chế độ chạy: `'line'` (theo phòng/line) hoặc mặc định (toàn bộ) | — |
| `lines` | Mã phòng (room code) khi `runType = 'line'` | — |
| `stage_plan_ids` | Mảng ID stage_plan khi chạy theo line | — |
| `wt_bleding` | Thời gian chờ (ngày) giữa PC → THT (lô thường) | `0` |
| `wt_bleding_val` | Thời gian chờ (ngày) giữa PC → THT (lô validation) | `1` |
| `wt_forming` | Thời gian chờ (ngày) giữa THT → ĐH (lô thường) | `0` |
| `wt_forming_val` | Thời gian chờ (ngày) giữa THT → ĐH (lô validation) | `1` |
| `wt_coating` | Thời gian chờ (ngày) giữa ĐH → BP (lô thường) | `0` |
| `wt_coating_val` | Thời gian chờ (ngày) giữa ĐH → BP (lô validation) | `1` |
| `wt_blitering` | Thời gian chờ (ngày) giữa BP → ĐG (lô thường) | `0` |
| `wt_blitering_val` | Thời gian chờ (ngày) giữa BP → ĐG (lô validation) | `5` |

> **Lưu ý**: Thời gian chờ (wait time) từ request tính theo **ngày**, được nhân `× 24 × 60` để chuyển sang **phút** trong code.

#### Luồng Xử Lý Chính (cập nhật 10/10/2026)

```
scheduleAll()  → withSchedulingLock()  (khoá is_scheduling theo phân xưởng; đang có người chạy → HTTP 423)
└── runScheduleAll($request)
    ├── 1. Khởi tạo: selectedDates, work_sunday, reason, prev_orderBy,
    │      limit_mold_change (mặc định true), mold_change_tolerance (giờ, mặc định 72),
    │      campaignSkipsMaintenance = config('scheduling.campaign_skip_maintenance', true)
    ├── 2. loadOffDate('asc')  → gộp ngày nghỉ thành khoảng 06:00 → 06:00
    ├── 3. start_date = request.start_date hoặc hôm nay, lúc 06:00
    │
    ├── [selectedStep == 'CNL'] → scheduleWeightStage(start_date) → return
    ├── [runType == 'line']     → scheduleLine(...) → shiftMaintenanceAfterSchedule() → return
    │
    ├── 4. scheduleWithHardDeadlines()          ← mục 6.1 (chen lịch theo hạn HH NL/BB)
    │      lặp tối đa 1 + config('scheduling.hard_deadline_reruns', 3) lượt, mỗi lượt trong savepoint:
    │      └── runScheduleGroups()  (trên bản clone "pristine" của controller)
    │          ├── a. scheduleDeadlinePriority()       nhóm CHEN THEO HẠN (chỉ có từ lượt 2)
    │          ├── b. scheduleIntermediate(i)  i = selectedStep → 3   BÁN THÀNH PHẨM
    │          ├── c. scheduleWarningMR(i)     i = selectedStep → 3   CẢNH BÁO NL/BB (EDF)
    │          ├── d. scheduleSensitiveProduct(i) i = 3 → selectedStep  NHẠY CẢM
    │          └── e. foreach promotional [0, 1]: foreach stage 3 → selectedStep:
    │                 Auto_scheduler_Stage_Forward(i, wt_normal, wt_val, start_date, promotional)
    │                 (0 = thương mại trước, 1 = khuyến mãi sau)
    ├── 5. shiftMaintenanceAfterSchedule()      ← mục 6.2 (dời BT-HC-TI bị chiến dịch đè)
    ├── 6. scanOverdueTasks()                    → campaign quá hạn biệt trữ (cho Pass 2)
    └── response: { overdueCampaigns, hard_deadline: {reruns, priority_lots, late[]}, maintenance_shifted[] }
```

- **Pass 2** (`scheduleAllPass2` → `runScheduleAllPass2`): xoá lịch các campaign quá hạn (chỉ dòng `finished = 0`, chưa `actual_start`, khác CĐ 8; bỏ qua `campaign_code` rỗng — từ 13/10/2026), `scheduleOverdueCampaigns` xếp chúng trước (VIP), rồi chạy lại b → e. Pass 2 KHÔNG có bước chen theo hạn (6.1), nhưng có bật `campaignSkipsMaintenance` và gọi `shiftMaintenanceAfterSchedule()`.
- **Plugin Kiểm soát tồn BTP** chạy SAU khi `scheduleAll` trả về (frontend gọi `/Schedual/wip-control/run` nếu có Max) – xem skill `wip-control`. Plugin dùng `WipAwareScheduler extends SchedualController` để gọi lại b → e (`rescheduleUnscheduled`), không có nhóm chen theo hạn.
- **Frontend** (`FullCalender.jsx`, modal Sắp lịch tự động): sau khi xong, nếu `hard_deadline.late` hoặc `maintenance_shifted` không rỗng thì hiện Swal liệt kê (thay cho toast "Hoàn Thành Sắp Lịch"); đường plugin thì danh sách BT-HC-TI hiện trong modal Kết quả kiểm soát BTP.

**Ý nghĩa thứ tự ưu tiên (nhóm trước chọn phòng/giờ trước, nhóm sau lấp chỗ trống):**
1. **Chen theo hạn** (`scheduleDeadlinePriority`): lô sẽ trễ Ngày HH NL chính / HH BB + cả chiến dịch của nó (mục 6.1).
2. **Bán thành phẩm** (`scheduleIntermediate`): công đoạn trước đã có lịch (`prev.start` not null), xếp theo `prev.start ASC`. ⚠️ Nhóm này KHÔNG xét hạn; đây là lý do lô hạn gần từng bị lô hạn xa chiếm phòng (sự cố Stadxicam 7.5 lô 051026, 08/10/2026) → sinh ra mục 6.1.
3. **Cảnh báo NL/BB** (`scheduleWarningMR`): lô có ít nhất một cột NL/BB, sắp `LEAST(expired_material_date, allow_weight_before_date, preperation_before_date, blending_before_date, forming_before_date, coating_before_date, parkaging_before_date, expired_packing_date) ASC` (EDF), rồi `prev.start`.
4. **Sản phẩm nhạy cảm** (`scheduleSensitiveProduct`): `quarantine_total > 0`.
5. **Thương mại** (`promotional_products = 0`) theo `order_by` (hoặc `prev.start` khi `prev_orderBy`).
6. **Khuyến mãi** (`promotional_products = 1`) xếp sau cùng.

> ⚠️ Các nhóm b, c (và nhóm chen a) gọi với thời gian chờ **0** (`scheduleIntermediate($i, 0, 0, ...)`); chỉ nhóm e dùng `wt_*`. Ngoài ra 8 ô thời gian chờ trên modal thiếu thuộc tính `name` nên KHÔNG BAO GIỜ gửi lên backend → nhóm e luôn dùng mặc định (`wt_*_val`: THT 1 ngày, ĐH/BP/ĐG 5 ngày; lô thường 0). Đừng "sửa" thời gian chờ của nhóm chen sang 5 ngày: lô thẩm định 051026 sẽ không kịp hạn BB (đã thử 08/10/2026).

---

### 5.3. Hàm Sắp Lịch Bán Thành Phẩm: `scheduleIntermediate()`
**Vị trí:** [L4511-L4632](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4511-L4632)

#### Điều Kiện Lọc Task
- `stage_code = stageCode`
- `finished = 0` (chưa hoàn thành)
- `not_schedule = 0` (không bị loại trừ)
- `active = 1` (còn hoạt động)
- `start IS NULL` (chưa được xếp lịch)
- `prev.start IS NOT NULL` (công đoạn trước ĐÃ được xếp lịch)
- `after_weigth_date IS NOT NULL` (đã cân nguyên liệu)
- Nếu `stage_code == 7`: thêm `after_parkaging_date IS NOT NULL` (đã có bao bì)
- Lọc theo `deparment_code` của user hiện tại
- Sắp xếp theo `prev.start ASC` (công đoạn trước bắt đầu sớm nhất → ưu tiên xếp trước)

#### Logic Xử Lý
```
Với mỗi task:
├── Xác định waite_time: is_val ? waite_time_val_batch : waite_time_nomal_batch
├── [Nếu campaign_code == null]
│   └── sheduleNotCampaing(task, stageCode, waite_time, start_date, null)
└── [Nếu có campaign_code]
    ├── Skip nếu campaign_code đã xử lý
    └── Gom tất cả task cùng campaign → sortBy('batch')
        └── scheduleCampaign(campaignTasks, stageCode, waite_time, start_date, null)
```

---

### 5.4. Hàm Sắp Lịch Sản Phẩm Nhạy Cảm: `scheduleSensitiveProduct()`
**Vị trí:** [L4634-L4730](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4634-L4730)

#### Khác Biệt So Với `scheduleIntermediate()`
- **Thêm JOIN** `intermediate_category` để lấy `quarantine_total` (số ngày biệt trữ).
- **Thêm điều kiện**: `quarantine_total > 0`.
- **Tính toán `start_date_temp`**: Lấy `responsed_date - quarantine_total` ngày. Nếu giá trị này > `start_date` → dùng nó thay vì `start_date`. Điều này đảm bảo sản phẩm nhạy cảm được lập lịch muộn hơn nếu có đủ thời gian biệt trữ trước ngày giao hàng.

---

### 5.5. Hàm Sắp Lịch Chính Theo Stage: `Auto_scheduler_Stage_Forward()`
**Vị trí:** [L4732-L4878](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4732-L4878)

#### Logic
- Lấy tất cả task chưa được xếp lịch (`start IS NULL`) theo `stage_code`.
- **Nếu `prev_orderBy == true` và `stageCode > 3`**: Sắp xếp theo `prev.start ASC` (theo thời gian bắt đầu của công đoạn trước).
- **Ngược lại**: Sắp xếp theo `order_by ASC` (thứ tự ưu tiên do người dùng thiết lập).
- Duyệt từng task:
  - Lô đơn → `sheduleNotCampaing()`
  - Lô campaign → gom nhóm → `scheduleCampaign()`

---

### 5.6. Hàm Sắp Lịch Cân Nguyên Liệu: `scheduleWeightStage()`
**Vị trí:** [L4880-L4963](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4880-L4963)

#### Đặc Thù
- Chỉ xử lý `stage_code IN (1, 2)` (cân chính, cân phụ).
- **Lập lịch ngược** dựa trên `next.start` (thời gian bắt đầu của công đoạn SAU):
  - Lấy `next.start`, trừ lùi 3 ngày làm việc (bỏ qua ngày nghỉ) → thời điểm cần bắt đầu cân.
- Sắp xếp theo `next.start ASC`.
- Dùng `scheduleweight()` (không phải `sheduleNotCampaing()`).

#### Điều Kiện Lọc
- `sp.active = 1`, `next.active = 1`
- `sp.start IS NULL`, `sp.finished = 0`, `next.finished = 0`
- `next.start > now()` (công đoạn sau đã được xếp và chưa bắt đầu)
- `after_weigth_date IS NOT NULL`

---

### 5.7. Hàm Sắp Lịch Theo Line: `scheduleLine()`
**Vị trí:** [L4965-L5111](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4965-L5111)

#### Tham Số
- `required_room`: Mã phòng cố định để xếp tất cả task vào.
- `stage_plan_ids`: Mảng ID stage_plan cần xếp (do frontend truyền).

#### Logic
- Nếu `prev_orderBy == true` và `stageCode >= 4`: sắp xếp theo `prev.start ASC`.
- Ngược lại: sắp xếp theo `order_by_line ASC`.
- Duyệt từng task → ép tất cả vào phòng `required_room`.
- Task đơn → `sheduleNotCampaing(task, ..., required_room)`.
- Campaign → `scheduleCampaign(campaignTasks, ..., required_room)`.

---

### 5.8. Hàm Lõi: `sheduleNotCampaing()` – Xếp Lịch 1 Lô Đơn
**Vị trí:** [L5113-L5468](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L5113-L5468)

Đây là hàm cốt lõi xử lý việc tìm phòng + thời gian tối ưu cho **một lô đơn lẻ** (không thuộc campaign).

#### Bước 1: Xác Định Thời Điểm Bắt Đầu Sớm Nhất (`earliestStart`)

Gom tất cả các "ứng viên thời gian" vào mảng `$candidates`, rồi lấy **MAX**:

| Ứng viên | Mô tả |
|-----------|-------|
| `now()` | Thời điểm hiện tại (làm tròn lên 15 phút) |
| `start_date` | Ngày bắt đầu từ request |
| `after_weigth_date` | Ngày sau khi cân xong NL (nếu stage ≤ 6) |
| `allow_weight_before_date` | Ngày cho phép cân NL sớm nhất (nếu stage ≤ 6) |
| `after_parkaging_date` | Ngày sau khi có bao bì (nếu stage = 7) |
| `pred.end + waite_time` | Thời gian kết thúc predecessor + thời gian chờ |

> **Quy tắc**: `earliestStart = MAX(tất cả candidates)` → đảm bảo không vi phạm bất kỳ ràng buộc nào.

#### Bước 2: Chọn Phòng Sản Xuất (Room Selection)

**Ưu tiên lấy quota theo thứ tự:**

1. **Nếu task có `required_room_code`** hoặc `Line` được truyền vào → dùng phòng đó.
2. **Nếu task là lô validation (`code_val` != null)**:
   - Stage = 3 và batch > 1: tìm phòng đã sử dụng cho lô val đầu tiên (batch 1) → cùng phòng.
   - Stage > 3 và batch > 1: tìm phòng đã sử dụng cho cùng `code_val` ở stage hiện tại → ưu tiên phòng khác (phân tải).
3. **Mặc định**: Lấy tất cả phòng có quota `active = 1` cho `stage_code` và `intermediate_code` (hoặc `finished_product_code` nếu stage = 7).

**Truy vấn quota trả về**: `room_id`, `p_time_minutes` (thời gian chuẩn bị), `m_time_minutes` (thời gian sản xuất), `C1_time_minutes` (vệ sinh cấp 1), `C2_time_minutes` (vệ sinh cấp 2).

#### Bước 3: Tìm Phòng & Thời Gian Tối Ưu

```
Với mỗi room trong danh sách rooms:
│
├── Tính intervalTimeMinutes = p_time + m_time (× ratio nếu stage 7 + only_parkaging)
│
├── Gọi findEarliestSlot2(room_id, earliestStart, intervalTime, C2_time, tank, keep_dry, ...)
│   → Trả về candidateStart (thời điểm sớm nhất phòng này rảnh)
│
└── So sánh: nếu candidateStart < bestStart → chọn phòng này
```

> **`ratio`**: Nếu stage = 7 và `only_parkaging == 1` → `ratio = percent_parkaging / 100`. Dùng để giảm thời gian sản xuất khi chỉ đóng gói một phần.

#### Bước 4: Áp Dụng Ngày Nghỉ & Tính Toán Thời Gian Cuối

```
bestStart = skipOffTime(bestStart, offDate, bestRoom)  → nhảy qua ngày nghỉ

bestEnd = addWorkingMinutes(bestStart, finalInterval, bestRoom)  → cộng phút làm việc (bỏ qua ngoài ca, Chủ nhật, ngày nghỉ)

start_clearning = bestEnd
end_clearning = addWorkingMinutes(start_clearning, C2_time, bestRoom)
```

> **`finalInterval`** được tính lại từ quota của bestRoom (không dùng giá trị tạm từ vòng lặp), minimum = 15 phút.

#### Bước 5: Lưu Lịch

Gọi `saveSchedule(1, task.id, bestRoom, bestStart, bestEnd, start_clearning, end_clearning, 2, 1)`.

#### Bước 6: Đệ Quy Lập Lịch Công Đoạn Kế Tiếp

Nếu task có `nextcessor_code` và `next_stage_code <= max_Step`:
→ Truy vấn task ở công đoạn kế tiếp.
→ Gọi đệ quy `sheduleNotCampaing(nextTask, next_stage_code, waite_time, bestEnd, null)`.

> Cơ chế này tạo **chuỗi liên tục** (chain scheduling): khi 1 lô PC được xếp xong → tự động xếp luôn THT → ĐH → BP → ĐG nếu có thể.

---

### 5.9. Hàm Lõi: `scheduleCampaign()` – Xếp Lịch Campaign (Nhiều Lô Liên Tục)
**Vị trí:** [L5470-L6044](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L5470-L6044)

Campaign là nhóm nhiều lô (batch) của cùng sản phẩm chạy liên tục trên cùng phòng, chỉ cần vệ sinh cấp 1 (C1) giữa các lô, vệ sinh cấp 2 (C2) chỉ ở lô cuối.

#### Bước 1: Xác Định `earliestStart`

Ràng buộc công đoạn trước được áp **theo từng lô**, và phụ thuộc nhịp lô (slot) của **từng phòng** nên phải tính riêng cho mỗi phòng trong vòng chọn phòng:

```
predReadyList[N] = pred_end[N] + waite_time      (bỏ qua predecessor ở stage 1, 2)
baseEarliestStart = MAX(now, start_date, after_weigth_date, after_parkaging_date, ...)

Với mỗi phòng ứng viên:
    slot_room = m_time(phòng) × ratio + C1_time(phòng)
    earliestStart(phòng) = campaignEarliestStart(baseEarliestStart, predReadyList, slot_room)
                         = MAX( baseEarliestStart, MAX_N( predReadyList[N] − N × slot_room ) )
```

> **Vì sao trừ `N × slot`**: lô thứ N bắt đầu tại `T + N × slot`, nên để lô N không sớm hơn công đoạn trước thì `T >= predReady[N] − N × slot`.

> ⚠️ Trước 18/08/2026 công thức này dùng `avg_slot_time` = trung bình `m_time` của **mọi phòng** trong quota. Khi phòng được chọn chạy nhanh hơn mức trung bình, mỗi lô lệch sớm dần và các lô cuối chiến dịch bắt đầu trước khi công đoạn trước kết thúc (sự cố Paracetamol EG 1g, lệch tới 108 giờ). Nay dùng nhịp của chính phòng đang xét.

#### Bước 2: Chọn Phòng

Giống `sheduleNotCampaing()`, với thêm logic:
- **Liên hệ PC → THT (stage 3 → 4)**: Nếu phòng PC trước là room `6, 7` → ưu tiên phòng THT `13, 14`. Nếu PC ở room `10` → ưu tiên THT room `17`. Rollback nếu filter trống.

#### Bước 3: Tính Tổng Thời Gian Campaign

```
totalMinutes = p_time + (count × m_time) + (count - 1) × C1_time + C2_time
```

> Nếu `totalTimeCampaign` (từ campaign trước) > `totalMinutes` → dùng `totalTimeCampaign` để đảm bảo phòng được book đủ lâu.

#### Bước 4: Xếp Thử → Kiểm Tra Từng Lô → Dời Cả Chiến Dịch

`buildCampaignBatchTimes()` tính trước thời gian của **tất cả** các lô, sau đó đối chiếu từng lô với `predReadyList`:

```
batchPlan = buildCampaignBatchTimes(tasks, bestRoom, bestStart, stageCode)

Lặp tối đa 5 lần:
├── shift = MAX_N( predReadyList[N] − batchPlan[N].start )   (chỉ tính lô vi phạm)
├── Nếu shift <= 0 → thoát (lịch hợp lệ)
├── bestStart = findEarliestSlot2(bestRoom, bestStart + shift, ...)
│   └── Không tìm được slot mới / không tiến triển → giữ nguyên, thoát (chống lặp vô hạn)
└── batchPlan = buildCampaignBatchTimes(..., bestStart, ...)
```

> **Dời cả chiến dịch, không chèn khoảng trống** giữa các lô — campaign phải chạy liên tục, chỉ xen vệ sinh cấp 1.

> Lưới an toàn này bắt các trường hợp nhịp thực tế ngắn hơn `slot_room`, ví dụ campaign ĐG có `percent_parkaging` khác nhau giữa các lô (`slot_room` tính theo tỉ lệ của lô đầu).

Sau khi chốt được `batchPlan`, mỗi lô được lưu theo đúng thời gian đã kiểm tra:

```
foreach batchPlan:
│
├── [Batch đầu tiên (counter == 1)]
│   ├── duration = p_time + m_time (chuẩn bị + sản xuất)
│   ├── cleaning = C1 (nếu >1 batch) hoặc C2 (nếu chỉ 1 batch)
│   └── first_in_campaign = 1
│
├── [Batch cuối cùng (counter == count)]
│   ├── duration = m_time (chỉ sản xuất, không chuẩn bị)
│   ├── cleaning = C2 (vệ sinh cấp 2)
│   └── first_in_campaign = 0
│
├── [Batch giữa]
│   ├── duration = m_time
│   ├── cleaning = C1 (vệ sinh cấp 1)
│   └── first_in_campaign = 0
│
└── saveSchedule(first_in_campaign, task.id, bestRoom, start, end, start_clearning, end_clearning, ...)
```

> Toàn bộ phép tính thời lượng ở trên nằm trong `buildCampaignBatchTimes()`, dùng chung cho cả lần xếp thử và lần lưu — bảo đảm lịch đã kiểm tra và lịch lưu luôn khớp tuyệt đối.

#### Bước 5: Đệ Quy Campaign Kế Tiếp

Nếu có `nextcessor_code` và stage kế `<= max_Step` (LUÔN LUÔN, không xét `immediately` — xem bảng cột `stage_plan`):
→ Gom tất cả `nextcessor_code` từ campaign tasks.
→ Query task ở stage kế → gọi `scheduleCampaign()` cho campaign công đoạn sau.
→ Truyền `totalTimeCampaign` để pipeline balancing.

---

### 5.10. Hàm Xếp Lịch Cân NL: `scheduleweight()`
**Vị trí:** [L6047-L6264](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L6047-L6264)

#### Đặc Thù
- **Tính ngày bắt đầu**: `next.start` (công đoạn kế) → trừ lùi **3 ngày làm việc** (bỏ qua selectedDates/ngày nghỉ).
- **Mode campaign** (`$mode = true`): Nhận collection tasks, gộp tất cả batch lên cùng slot.
  - `campaign_index` = 1 + (quota.campaign_index − 1) × (count − 1) → lô đầu trọn M, mỗi lô thêm (hệ số − 1) × M (25/11/2026 user cho khớp Gợi ý lịch cân; trước đây × count).
  - `maxofbatch_campaign`: giới hạn số batch tối đa trong 1 lần cân.
- **Mode đơn** (`$mode = false`): Xử lý 1 task duy nhất.
- Phòng cân không có thời gian chuẩn bị riêng theo stage 1/2.

---

### 5.11. Các Hàm Phụ Trợ

#### `loadOffDate(string $sort)` – Tải Ngày Nghỉ
**Vị trí:** [L4140-L4222](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4140-L4222)

- Nguồn mặc định của `selectedDates` là bảng `off_days`. Từ 06/11/2026 bảng này KHÔNG nhập tay nữa (đã bỏ màn hình
  Dữ Liệu Gốc › Cập nhật ngày nghỉ) mà do `php artisan offdays:sync` (05:30 hằng ngày, `OffDaysSyncService`) đồng bộ
  6 tháng tới từ cờ `is_holiday` của API eO2 `range` (bộ phận 4, nhẹ nhất; lịch nghỉ giống nhau mọi bộ phận) + mọi
  Chủ nhật (quy tắc chung thắng cả Chủ nhật làm bù của eO2). Ngày đã qua giữ nguyên.
- **Ngoại lệ theo phân xưởng (15/12/2026, user yêu cầu):** bảng `off_days_exception` (`off_date`, `deparment_code`,
  `note`, unique theo cặp) = ngày nghỉ công ty mà phân xưởng đó vẫn đi làm; nhập ở Dữ Liệu Gốc › Ngày Làm Việc Ngoại
  Lệ (`OffDaysExceptionController`, ma trận ngày × PX, quyền `materData_offDaysException`, chỉ cho tick ngày có trong
  `off_days`). Đọc qua `App\Support\OffDays::query($production)` (= off_days trừ ngoại lệ của PX; bảng chưa có thì
  bỏ qua). Áp cho: `view()` → `off_days` gửi Gantt (nền ngày nghỉ, kéo thả, `selectedDates` mặc định của Sắp Lịch Tự
  Động), `ScheduleRerouteService::loadOffRanges` (theo `$source->deparment_code`), `FindsRoomSlots::loadOffRanges`
  (Gợi ý cân / ĐGTC Offline). KHÔNG áp (vẫn lịch công ty): ngày nhận hàng `receive_*_date` (kho), `OffDays::all()` /
  KCS, báo cáo, Dashboard nhân sự, lịch Bảo Trì.
  `addWorkingMinutes()` bỏ Chủ nhật cứng (khi không tick Làm Chủ Nhật) TRỪ Chủ nhật PX của phòng đi làm
  (`OffDays::exceptionDates($room->deparment_code)`).
  Hộp thoại Sắp Lịch Tự Động (user 15/12/2026): ô lịch có 2 chế độ (người có quyền) — "Chọn cho lần chạy này" (như cũ,
  chỉ đổi `selectedDates`) và "<PX> đi làm (lưu)": bấm ngày nghỉ công ty → POST `/materData/offDaysException/toggle`
  ngay, ngày đó bỏ khỏi `selectedDates`/`offDays` (bỏ đi làm thì chọn lại). Ngày nghỉ công ty có chấm đỏ, ngày PX đi
  làm tô xanh (`dateTemplate`). `view()` trả thêm `company_off_days`, `off_day_exceptions`, `can_edit_off_day_exception`.
  Gantt: nền `.fc-ngay-lam-bu` (sự kiện nền `offex-<ngày>`, `is_off_exception`) + nhãn ngày `.fc-slot-lam-bu`.
- Parse `selectedDates` thành các khoảng off `[start: 06:00, end: 06:00 ngày sau]`.
- **Gộp ngày liên tiếp** thành 1 block lớn (tối ưu hóa).
- Sort theo `start` (asc/desc).
- Kết quả lưu vào `$this->offDate`.

#### `skipOffTime(Carbon $time, array $offDateList, ?int $roomId)` – Nhảy Qua Ngày Nghỉ
**Vị trí:** [L3943-L4007](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L3943-L4007)

- Nếu `$time` nằm trong khoảng off → trả về `off.end` (nhảy tới cuối).
- Nếu `roomId` được truyền → cũng kiểm tra thêm `roomAvailability` (phòng bận).
- Nếu `$time` nằm trước tất cả off → trả về chính nó.

#### `loadRoomAvailability(string $sort, int $roomId)` – Tải Lịch Bận Phòng
**Vị trí:** [L4009-L4138](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4009-L4138)

- Query `stage_plan` lấy tất cả event **chưa hoàn thành** (`finished = 0`) + **trong tương lai** (`end >= now()`).
- **Lô đơn**: lấy `start → COALESCE(end_clearning, end)`.
- **Campaign**: GROUP BY `campaign_code`, lấy `MIN(start) → MAX(COALESCE(end_clearning, end))` → coi cả campaign như 1 block lớn.
- **Merge overlapping blocks** để tránh trùng lặp.
- Kết quả lưu vào `$this->roomAvailability[$roomId]`.

#### `findEarliestSlot2()` – Tìm Slot Trống Sớm Nhất
**Vị trí:** [L4224-L4301](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4224-L4301)

```
Input: roomId, Earliest, intervalTime, C2_time, requireTank, requireAHU, ...
Output: Carbon (thời điểm bắt đầu sớm nhất có thể)
```

**Thuật toán:**
1. Load room availability (busyList).
2. `current_start = skipOffTime(Earliest)`.
3. Duyệt từng busy block:
   - Nếu `current_start < busy.start`:
     - Tính `gap = current_start → busy.start`.
     - Tính `offTime` trong gap (iterative expansion).
     - Nếu `gap >= need + offTime` → **tìm thấy slot** → return.
   - Nếu `current_start` nằm trong busy → nhảy tới `busy.end`, skipOffTime lại.
4. Nếu hết busyList → return `current_start` (phòng trống phía sau).

#### `addWorkingMinutes(Carbon $start, int $minutes, int $roomId, bool $workSunday)` – Cộng Phút Làm Việc
**Vị trí:** [L6266-L6384](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L6266-L6384)

- Tra cứu **ca làm việc** của phòng từ bảng `room`:
  - `sheet_regular = 1` → Ca hành chánh: 07:00 – 16:00.
  - `sheet_1 = 1` → Ca 1: 06:00 – 14:00.
  - `sheet_2 = 1` → Ca 2: 14:00 – 22:00.
  - `sheet_3 = 1` → Ca 3: 22:00 – 06:00 (qua ngày, biểu diễn 22 → 30).
- Bỏ qua **Chủ nhật** (nếu `workSunday = false`).
- Cộng dồn phút chỉ trong khoảng ca làm việc, nhảy qua thời gian ngoài ca.

#### `findLatestSlot()` – Tìm Slot Trống Muộn Nhất (Backward)
**Vị trí:** [L6386-L6573](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L6386-L6573)

- Tương tự `findEarliestSlot2()` nhưng duyệt **ngược** từ `latestEnd`.
- Kiểm tra thêm: **Tank overlap** (tối đa `maxTank` lô dùng tank cùng lúc) và **AHU overlap** (tối đa 3 lô cùng AHU group cho stage = 7, keep_dry = 1).
- Trả về `false` nếu không tìm được slot (vượt quá 100 lần thử).

#### `saveSchedule()` – Lưu Kết Quả Xếp Lịch
**Vị trí:** [L4303-L4373](file:///c:/PMS/Production_Plan/app/Http/Controllers/Pages/Schedual/SchedualController.php#L4303-L4373)

**Dữ liệu cập nhật vào `stage_plan`:**

| Trường | Giá trị |
|--------|---------|
| `first_in_campaign` | 1 (batch đầu campaign) / 0 |
| `resourceId` | Room ID |
| `start` | Thời điểm bắt đầu sản xuất |
| `end` | Thời điểm kết thúc sản xuất |
| `start_clearning` | Thời điểm bắt đầu vệ sinh |
| `end_clearning` | Thời điểm kết thúc vệ sinh |
| `title_clearning` | `'VS-I'` hoặc `'VS-II'` |
| `scheduling_direction` | 1 (forward) / 0 (backward) |
| `AHU_group` | Nhóm AHU từ bảng room |
| `schedualed_at` | Thời điểm xếp lịch |
| `receive_packaging_date` | Ngày nhận bao bì (tính = start - 1 ngày, bỏ qua off_days) |

**Nếu `submit == 1`** (lô đã duyệt):
- Đồng bộ `packaging_date` qua `syncPackagingDate()`.
- Ghi lịch sử vào `stage_plan_history` (version, start, end, resourceId, người xếp, lý do).

---

### 5.12. Sơ Đồ Tổng Thể Quan Hệ Giữa Các Hàm

```
scheduleAll()
│
├── scheduleWeightStage()
│   └── scheduleweight()  (mode đơn / mode campaign)
│
├── scheduleLine()
│   ├── sheduleNotCampaing()
│   └── scheduleCampaign()
│
├── scheduleIntermediate()
│   ├── sheduleNotCampaing()
│   └── scheduleCampaign()
│
├── scheduleSensitiveProduct()
│   ├── sheduleNotCampaing()
│   └── scheduleCampaign()
│
└── Auto_scheduler_Stage_Forward()
    ├── sheduleNotCampaing()
    └── scheduleCampaign()

Hàm phụ trợ dùng chung:
├── loadOffDate()          → Tải ngày nghỉ
├── skipOffTime()          → Nhảy qua ngày nghỉ / phòng bận
├── loadRoomAvailability() → Tải lịch bận phòng
├── findEarliestSlot2()    → Tìm slot trống sớm nhất (forward)
├── findLatestSlot()       → Tìm slot trống muộn nhất (backward)
├── addWorkingMinutes()    → Cộng phút chỉ trong ca làm việc
└── saveSchedule()         → Lưu kết quả vào DB
```

---

### 5.13. Cấu Trúc Dữ Liệu Chính

#### Bảng `stage_plan` (Kế hoạch công đoạn)
| Trường | Mô tả |
|--------|-------|
| `id` | PK |
| `plan_master_id` | FK → plan_master |
| `product_caterogy_id` | FK → finished_product_category |
| `code` | Mã duy nhất của stage plan (vd: `PM001_3`) |
| `stage_code` | Mã công đoạn (1-8) |
| `weigh_index` / `weigh_name` | Lần thứ mấy + tên lần của công đoạn tách: Cân NL (mục 6.5c), PC, THT (mục 6.5d) – 08/12/2026; công đoạn khác = 1 / null |
| `predecessor_code` | Mã stage_plan công đoạn trước |
| `nextcessor_code` | Mã stage_plan công đoạn sau |
| `campaign_code` | Mã campaign (null nếu lô đơn) |
| `resourceId` | FK → room.id (phòng được gán) |
| `start` | Thời điểm bắt đầu (null = chưa xếp) |
| `end` | Thời điểm kết thúc |
| `start_clearning` | Bắt đầu vệ sinh |
| `end_clearning` | Kết thúc vệ sinh |
| `title_clearning` | VS-I / VS-II |
| `tank` | Cần bể chứa (0/1) |
| `keep_dry` | Cần AHU/hút ẩm (0/1) |
| `order_by` | Thứ tự ưu tiên |
| `required_room_code` | Mã phòng bắt buộc (null = tự chọn) |
| `immediately` | **KHÔNG DÙNG** (06/11/2026): lõi luôn xếp tiếp công đoạn sau tới `max_Step` cho mọi lô (`sheduleNotCampaing` và `scheduleCampaignBody`); đã gỡ nút/cột ⚡ ở KHSX, route `PUT /Schedual/immediately` và hàm `immediately()`. Cột CSDL còn giữ, chỉ còn trong `select`/sao lưu. Đừng thêm lại điều kiện theo cột này. |
| `finished` | Đã hoàn thành (0/1) |
| `active` | Còn hoạt động (0/1) |
| `not_schedule` | Loại trừ khỏi lịch tự động (0/1) |
| `first_in_campaign` | Batch đầu tiên trong campaign (0/1) |
| `scheduling_direction` | 1 = forward, 0 = backward |

#### Bảng `quota` (Năng suất phòng)
| Trường | Mô tả |
|--------|-------|
| `room_id` | FK → room |
| `stage_code` | Công đoạn |
| `intermediate_code` | Mã bán thành phẩm |
| `finished_product_code` | Mã thành phẩm |
| `p_time` | Thời gian chuẩn bị (TIME) |
| `m_time` | Thời gian sản xuất (TIME) |
| `C1_time` | Thời gian vệ sinh cấp 1 (TIME) |
| `C2_time` | Thời gian vệ sinh cấp 2 (TIME) |
| `weigh_index` | Định mức của lần thứ mấy cho Cân NL / PC / THT (mặc định 1, mục 6.5c-d); nằm trong khóa duy nhất |
| `campaign_index` | Hệ số campaign cho cân NL |
| `maxofbatch_campaign` | Số batch tối đa trong 1 campaign cân NL |
| `active` | Còn hoạt động (0/1) |

#### Bảng `room` (Phòng sản xuất)
| Trường | Mô tả |
|--------|-------|
| `id` | PK |
| `code` | Mã phòng |
| `stage_code` | Công đoạn chính của phòng |
| `sheet_regular` | Ca hành chánh (0/1) |
| `sheet_1` | Ca 1: 06-14h (0/1) |
| `sheet_2` | Ca 2: 14-22h (0/1) |
| `sheet_3` | Ca 3: 22-06h (0/1) |
| `AHU_group` | Nhóm AHU (0 = không có) |

---

## 6. Các Cơ Chế Bổ Sung (10/2026) – Đọc Kỹ Trước Khi Sửa

### 6.1. Chen Lịch Theo Hạn HH NL Chính / HH BB (`scheduleWithHardDeadlines`)

**Mục tiêu (yêu cầu người dùng 08/10/2026):** 5 mốc trên `plan_master` không được vi phạm: Ngày có đủ NL (`after_weigth_date`), Ngày có đủ BB (`after_parkaging_date`), Ngày được phép cân (`allow_weight_before_date`), Ngày HH NL chính (`expired_material_date`), Ngày HH BB (`expired_packing_date`).
- 3 mốc "có đủ / được phép cân" là **mốc sớm nhất**, đã chặn trong `$candidates` của `sheduleNotCampaing` và `scheduleCampaign` (stage ≤ 6: `after_weigth_date`, `allow_weight_before_date`; stage 7: `after_parkaging_date`).
- 2 mốc HH là **mốc muộn nhất**, lõi xếp tiến nên không thể chặn trực tiếp → dùng cơ chế chen + sắp lại dưới đây.

**Thuật toán:**
1. `$runIds` = các dòng `stage_plan` của phân xưởng, stage 3..selectedStep, `finished=0, active=1, start IS NULL` (chỉ dòng lượt này xếp mới bị đánh giá).
2. `$pristine = clone $this` ngay sau khi cấu hình (chưa có cache phòng/khuôn).
3. Lượt 0: `DB::beginTransaction()` (savepoint) → `$this->runScheduleGroups()` → `hardDeadlineLate($runIds, $today)`.
4. `hardDeadlineLate`: PC (stage 3) bắt đầu sau `expired_material_date`, hoặc ĐG (stage 7) bắt đầu sau `expired_packing_date`, so theo **NGÀY** (`substr(start,0,10) > deadline`, giống cảnh báo Gantt `criticalChecks`). `avoidable = deadline >= max(hôm nay, after_weigth_date, allow_weight_before_date)` (PC) hoặc `max(hôm nay, after_parkaging_date)` (ĐG). Một lô trễ cả PC và ĐG giữ dòng stage lớn hơn.
5. Điểm = `[số lô trễ avoidable, tổng ngày trễ]`, giữ lượt tốt nhất (so mảng PHP).
6. `expandDeadlinePriority`: thêm lô trễ vào `$deadlinePriority[pm] = ['deadline' => Y-m-d, 'upto' => stage]`, rồi **kéo theo mọi lô cùng `campaign_code`** ở các công đoạn ≤ upto (lặp tới khi không đổi) → không tách chiến dịch.
7. Không còn lô trễ avoidable, hoặc không thêm được lô mới, hoặc hết số lượt → nếu lượt hiện tại là tốt nhất thì `DB::commit()`; ngược lại rollback và chạy lại với `priority` của lượt tốt nhất rồi commit. Còn lại: `DB::rollBack()` và lượt mới trên `clone $pristine` với `deadlinePriority = $next`.
8. `scheduleDeadlinePriority` (nhóm a): với stage 3 → selectedStep, lấy các dòng của lô trong `deadlinePriority` có `upto >= stage`, sắp theo hạn của chiến dịch (min deadline các lô) rồi `order_by`, gọi `sheduleNotCampaing` / `scheduleCampaign` với **wait 0**.
9. Kết quả trả về `hard_deadline.late[]` = {stage_plan_id, plan_master_id, stage_code, batch, rule, deadline, start, late_days, avoidable}; log `Sắp lịch: chen lô theo hạn HH NL/BB`.

**Config:** `scheduling.hard_deadline_reruns` (mặc định 3; **0 = tắt**). Không có file config riêng, chỉ đọc `config()` với mặc định.
**Chi phí:** mỗi lượt sắp lại ≈ 1 lần chạy lõi (PXV1 ~40 s) → có lô cần chen thì ~80 s.
**Kết quả thử PXV1 08/10/2026:** vi phạm HH NL/BB 9 → 3 (3 lô còn lại hạn đã qua), ĐG trễ ngày cần hàng 228 → 217 lô, không tăng đè giờ / sai thứ tự.
**Giới hạn:** Pass 2 và vòng sắp lại của plugin không có nhóm chen (plugin tự chặn vi phạm MỚI).

### 6.2. Chiến Dịch Xếp Xuyên BT-HC-TI, Rồi Dời BT-HC-TI (`MaintenanceShiftService`)

**Yêu cầu người dùng 08/10/2026:** khi sắp lịch tự động (lõi và plugin), lô **chiến dịch** không cần tránh lịch BT-HC-TI (stage_code 8) để tối ưu thời gian chiến dịch; BT-HC-TI được dời sau đó. **Lô lẻ vẫn tránh** BT-HC-TI trong lõi.

**Lõi:**
- `protected bool $campaignSkipsMaintenance` = `config('scheduling.campaign_skip_maintenance', true)`, bật ở `runScheduleAll`, `runScheduleAllPass2`, `WipAwareScheduler::configure`.
- `scheduleCampaign()` giờ là wrapper: lưu cờ cũ, đặt `$ignorePendingMaintenance = $campaignSkipsMaintenance`, gọi `scheduleCampaignBody()` (thân cũ), `finally` trả cờ. (Đệ quy công đoạn sau vẫn gọi `scheduleCampaign` → qua wrapper.)
- `loadRoomAvailability()`: khi `$ignorePendingMaintenance` thì cả 2 truy vấn (lô lẻ, nhóm theo campaign) thêm `where(stage_code != 8 OR actual_start IS NOT NULL)` → BT-HC-TI đang làm (đã nhận phòng) vẫn chặn.
- Sau khi sắp: `shiftMaintenanceAfterSchedule()` → `app(MaintenanceShiftService::class)->shiftOverlapping(production, 'Dời BT-HC-TI sau lịch sản xuất (sắp lịch tự động)')`.

**`App\Services\MaintenanceShiftService::shiftOverlapping($production, $typeOfChange)`:**
1. BT-HC-TI chờ dời: stage 8, `active=1, finished=0, actual_start IS NULL, start >= now`, có `resourceId`; join `plan_master` lấy `expected_date`, `actual_batch`.
2. Khối bận theo phòng = dòng stage 3..7 (`active=1, finished=0`, `COALESCE(end_clearning,end) > now`) + `RoomOccupancyService::heldUntil()`.
3. Nhóm BT theo `resourceId|start|end|end_clearning` (một lịch nhiều thiết bị) → dời cùng nhau, giữ độ dài và vệ sinh (cộng cùng delta cho start/end/start_clearning/end_clearning).
4. Không bị đè → bỏ qua, TRỪ khi lịch từng bị bước này dời (có history `type_of_change LIKE HISTORY_PREFIX%`) mà đang trễ hạn → thử kéo về khe sớm hơn.
5. Bị đè → khe trống sớm nhất từ giờ cũ trở đi (nhảy tới cuối khối đè, lặp). **Được rơi vào ngày nghỉ** – bảo trì vốn hay xếp T7/CN (bản đầu cấm ngày nghỉ đã dời nhầm 22 lịch cố ý đặt cuối tuần).
6. Hạn BT `dueLimit()`: ngày tới hạn đọc từ title `Ngày tới hạn: dd/mm/yyyy` (không có thì `plan_master.expected_date`); `_HC` +0 ngày, `actual_batch = 'Monthly'` +7, loại khác +21 (giống `MaintenanceSchedualController::autoSchedual`). Trễ = ngày bắt đầu > limit.
7. Dời ra sau mà trễ → `latestGapBefore()`: khe trống muộn nhất trước giờ cũ (bội 15 phút, từ now) đủ dài; nếu ngày bắt đầu ≤ limit thì dùng. Không có → vẫn dời ra sau (nếu bị đè) hoặc giữ nguyên, báo `late: true`.
8. Ghi `stage_plan` + `StagePlanHistory::record` (version tra một lần cho cả nhóm id – bảng history không có index `stage_plan_id`).
9. Trả về `[{room, title, from, to, rows, due, late}]`; `to < from` = dời sớm, `to == from && late` = kẹt.

**Config:** `scheduling.campaign_skip_maintenance` (mặc định true; false = chiến dịch tránh BT như cũ, bước dời vẫn chạy).
**⚠️ Lệch quy tắc trên Gantt:** `FullCalender.jsx` tô viền đỏ BT trễ dùng `props.Inst_sch_type`, nhưng backend đã comment cột `quota_maintenance.Inst_sch_type` → Gantt luôn gia hạn 21 ngày kể cả Monthly. Trang Lịch Bảo Trì (`MaintenanceCalender .jsx`) và service dùng `actual_batch` (đúng hơn). Chưa sửa Gantt (đã đề xuất, chờ người dùng).
**Kết quả thử PXV1:** dời 21 lịch, 0 BT còn bị đè, ĐG trễ ngày cần hàng 219 → 193 lô.

### 6.3. Phòng Đang Nhận Phòng Bận Tới Giờ Dự Kiến Kết Thúc (`heldUntil`)

`loadRoomAvailability()` thêm khối `[received, expectedEnd]` từ `RoomOccupancyService::heldUntil()` (cache trong `$this->heldUntil`): lô đã Nhận phòng (actual_start ≥ TRACK_FROM) chưa Trả phòng → bận tới `actual_start + thời lượng kế hoạch`, nhưng không sớm hơn now. Trước đó phòng bị coi trống từ now khi lô chạy quá giờ. Từ 30/11/2026 Sự Kiện Khác (stage 9) cũng Nhận / Trả phòng được nên cũng giữ phòng theo `heldUntil`; có vệ sinh sau hay không xét `yields >= 0` (`RoomOccupancyService::hasCleaning`), KHÔNG xét `title_clearning` (cột mặc định 'VS').

### 6.4. Chiến Dịch: Mốc Sớm Nhất Lấy Từ MỌI Lô

Trong `scheduleCampaignBody`, `$candidates` lấy ngày MUỘN NHẤT của mọi lô trong campaign: stage ≤ 6 `after_weigth_date`, `allow_weight_before_date`; stage 7 `after_parkaging_date`. Lỗi cũ: điều kiện ngày được phép cân kiểm tra biến `$task` không tồn tại nên luôn bỏ qua, và chỉ xét lô đầu (sự cố Stadlacil 071026, 08/10/2026).

### 6.5. Sắp Khuôn Chống Trùng (ĐG + ĐH) Và Hạn Chế Xuống Khuôn (ĐG)

**Sắp khuôn chống trùng** (từ 05/11/2026 áp cho cả CĐ 5): `SchedualController::MOLD_STAGES = [5, 7]` (FE cũng có `MOLD_STAGES`). Một khuôn chỉ chạy trên tối đa `blister_mold.amount` phòng cùng lúc; khi sắp tự động, `findEarliestSlot2(..., $compatibleMolds)` dời giờ bắt đầu (bước 30 phút) tới khi có khuôn rảnh rồi ghi `stage_plan.blister_mold_id`.

| | CĐ 7 Đóng gói | CĐ 5 Định Hình |
| --- | --- | --- |
| Danh mục | `blister_mold` `stage_code = 7`, `blister_type_code` = loại máy ép vỉ | `blister_mold` `stage_code = 5`, `blister_type_code` = loại máy ĐH (từ 07/11/2026, bắt buộc) |
| Định mức | `finished_product_mold` theo **TP** (`finished_product_category_id`) | `intermediate_mold` theo **BTP** (`intermediate_code`), trang `/quota/mold/forming` |
| Phòng áp dụng | mọi phòng, lọc khuôn theo loại máy | chỉ phòng ĐH có `room.blister_type_code` (từ 07/11/2026; hiện S23, S24 – loại máy IMA Zibo mã 13; S25/S36 MG2 chưa có loại máy nên không kiểm soát), lọc khuôn theo loại máy |
| Hạn chế xuống khuôn | có (dưới) | **không** (user chọn 05/11/2026) |

- Mọi chỗ dùng khuôn đi qua helper: `declaredMolds($stage, $catId)`, `moldsForRoom($stage, $catId, $roomId)` (null = không sắp khuôn; [] = có định mức nhưng không khuôn nào lắp vừa → bỏ phòng), `moldConcurrentRooms()`, `pickBlisterMoldForPlan(..., $stageCode)`, `sanitizeBlisterMoldId(..., $stageCode)`. Không viết lại truy vấn `stage_code = 7` cứng.
- `stage_plan.blister_mold_id` dùng chung cho lô CĐ 5 và CĐ 7 (id khuôn duy nhất toàn bảng, đếm trùng theo `whereIn stage_code MOLD_STAGES`).
- Từ 06/11/2026 khuôn tách theo phân xưởng: `blister_mold.deparment_code` (dữ liệu cũ = PXV1), mã khuôn chỉ không trùng trong cùng phân xưởng (unique `deparment_code + code`). `declaredMolds` chỉ lấy khuôn cùng phân xưởng với TP/BTP (`blister_mold.deparment_code = fpc.deparment_code`); `view()` chỉ trả `blister_molds` của phân xưởng đang xem. `intermediate_mold` khoá theo mã BTP, nên trang Khuôn Định Hình chỉ xoá/ghi các dòng có khuôn của phân xưởng đang chọn.
- Cảnh báo `colorEvent`: Trùng khuôn, Sai khuôn (loại máy, hiện tên loại máy qua `blisterTypeName()`), Thiếu khuôn (phòng có `blister_type_code`) – cả 2 CĐ. Nút Kiểm tra định mức/Phân bổ khuôn (`checkMissingMoldQuotas`, `autoAllocateMold`) gồm lô CĐ 5 ở phòng ĐH có loại máy (tên lô ĐH có tiền tố `[ĐH]`).
- Client: `view()` trả thêm `intermediate_product_molds` (định mức BTP trải ra theo `finished_product_category_id`) và `resources[].require_mold` – từ 07/11/2026 là cột tính `ROOM_REQUIRE_MOLD_SQL` (CĐ 5 và có `blister_type_code`), không đọc cột `room.require_mold` nữa (cột còn trong CSDL, bỏ không). FE `getCompatibleMolds` lọc khuôn CĐ 5 theo `moldFitsRoomType` như CĐ 7.
- **Loại máy / nhóm máy** (07/11/2026, user yêu cầu mở rộng ngoài S23/S24): `blister_type.stage_code` (7 máy ép vỉ, 5 máy ĐH), trang Dữ Liệu Gốc › Nhóm Máy (tên cũ Loại Máy Ép Vỉ, route `pages.materData.blister_type.*` giữ nguyên; bỏ chặn `layout_test` trên menu). `code` = mã nhóm máy, các máy lắp lẫn khuôn chung mã; một mã chỉ thuộc một công đoạn (kiểm ở `BlisterTypeController::validator`) nên lõi không cần lọc theo stage khi so mã. Phòng SX chọn loại máy cho phòng CĐ 5/7 (chỉ loại máy cùng công đoạn, `RoomController::checkMachineType`); Khuôn Mẫu bắt buộc chọn loại máy cùng công đoạn với khuôn. Thêm máy ĐH cần kiểm soát khuôn = khai loại máy + chọn cho phòng + khai khuôn, **không sửa code**. SQL `database/sql/2026_11_07_machine_type_for_forming.sql` tạo loại máy IMA Zibo (CĐ 5) và gán cho phòng `require_mold = 1` + khuôn ĐH cũ.

**Hạn chế xuống khuôn (chỉ ĐG):** chọn phòng = phòng có giờ bắt đầu sớm nhất. Riêng stage 7 khi `limit_mold_change` bật: phòng có khuôn liền trước trùng mã khuôn được ưu tiên nếu bắt đầu trễ hơn phòng tốt nhất ≤ `mold_change_tolerance` giờ (mặc định 72).

### 6.5b. Sắp Lịch Cân Bán Tự Động Trên Gantt (20/11/2026)

Công cụ thủ công, KHÔNG thuộc lõi `scheduleAll` (không đổi nguyên lý sắp lịch tự động, chưa có trong tài liệu Nguyên lý cho khách hàng). File: `app/Services/WeighingAssistService.php` (nghiệp vụ), `app/Http/Controllers/Pages/Schedual/WeighingAssistController.php` (kế thừa SchedualController chỉ để trả `events/plan/sumBatchByStage` như `store()`), route `/Schedual/weighing/{status,suggest}` (POST, chỉ đọc) + `apply` (PUT, `AutoLockExecution`, kiểm quyền như `authorization` của Gantt: Admin/Schedualer cùng phân xưởng hoặc BOD), frontend `resources/js/Plugins/WeighAssist/index.jsx` (dòng chú thích "WeighAssist" trong FullCalender.jsx), CSS `.fc-weigh-need/.fc-weigh-planned` trong `calendar.css`.

- **Liên kết cân ↔ công đoạn sau** theo `w.nextcessor_code = n.code` của DÒNG CÂN: CĐ 1 → PC (3) hoặc THT (4, lô không có PC: ~1.630 dòng); CĐ 2 → ĐH (5) / BP (6), ít lô ĐG (7). Chỉ PC có `predecessor_code` trỏ về cân; ĐH/BP thì không.
- **⚖ Lô cần cân** (`status`): lô sau `finished=0`, chưa `actual_start`, có `start`, còn dòng cân `finished=0` → `need` (còn dòng cân `start` null) / `planned`. Bật thì ẩn mọi event khác (class `fc-event-hidden`), ẩn lịch cân đã xong, giữ BT/phòng bận trên phòng cân; lọc phòng: phòng cân luôn hiện (bỏ qua bộ lọc công đoạn/phòng) + phòng có lô cần cân.
- **Gợi ý** (`suggest`, không ghi): nhóm lô cùng `campaign_code` + stage + BTP (lô không chiến dịch đi một mình), nhóm có lô sau bắt đầu sớm nhất xếp trước; mỗi khối tối đa `quota.maxofbatch_campaign` lô của phòng đang xét; phòng = quota `intermediate_code` + stage + `finished_product_code='NA'` + active, phòng cùng phân xưởng, tôn trọng `required_room_code`; chọn phòng giờ bắt đầu sớm nhất (hoà → khối nhiều lô hơn → kết thúc sớm hơn).
- **Mốc sớm nhất** = max(now làm tròn 15', `after_weigth_date`, `allow_weight_before_date`, CĐ 1: `next.start − quarantine_weight` của BTP, **`MAX_DAYS_BEFORE` = 3 ngày trước ngày cần dùng** (user 25/11/2026): 06:00 của ngày sản xuất chứa `next.start` (ngày tính từ 06:00 như off_days) trừ 3 ngày lịch, `earliestFor()`). Khối chiến dịch (mặc định) lấy mốc của lô cần dùng muộn nhất (campaignChunk đã tách để vẫn kịp lô đầu); khối **Ghép** (`$merge`) chỉ lấy mốc 3 ngày của lô cần dùng **sớm nhất**, lô cần dùng muộn được cân sớm hơn 3 ngày → cảnh báo trong `warnings` (user 25/11/2026; các mốc khác vẫn max mọi lô). CĐ 2 KHÔNG áp 45 cứng như getEvents. Không dùng cận "7 ngày làm việc" của `scheduleweight()`.
- **Ghép cân chung** (user 25/11/2026, `suggest(..., merge: true)`, nút "Ghép cân chung (n)" hiện khi chọn ≥ 2 lô): mọi lô đang chọn cùng stage + BTP thành MỘT khối (nhóm `m|stage|BTP`), bỏ qua `campaign_code`, không giới hạn `maxofbatch_campaign` (vượt → `warnings`), không tách theo ngày. Chế độ mặc định (`c|`): ngoài giới hạn số lô, `campaignChunk()` dừng gom khi mốc 3 ngày của lô thêm vào > giờ cần dùng của lô đầu. KHÔNG ghi `campaign_code` khi lưu: getEvents gộp khối cân theo start + phòng + stage nên chung giờ là thành một khối. Frontend: khối nháp đang chọn (`selectedDrafts`) được gợi ý lại và thay khối cũ (không đưa vào `reserved`) – chọn khối ghép + Gợi ý = tách, chọn vài khối + Ghép = gộp. `wa.suggest(merge)` – đừng gắn thẳng `onClick={wa.suggest}` (event thành `merge` truthy).
- **Thời lượng khối n lô** = p + m × (1 + (campaign_index − 1) × (n − 1)); 1 lô = p + m (= lõi `scheduleweight` từ 25/11/2026 theo yêu cầu user; `store()`/`manualBatchTimes` thả tay lịch cân vẫn dùng `p + m × ci` cho từng lô – chưa đổi). VS sau khối: C2 > 0 → VS-II, không thì C1 / VS-I.
- **Giờ trống** (`findSlot`): khối + VS nằm trong ca phòng (sheet_regular 7–16; 3 ca liền = 24h), không giao ngày nghỉ `off_days` (06:00→06:00, chạm thì nhảy tới cuối khoảng nghỉ), không giao lịch `finished=0` của phòng (kể cả CĐ 8) + `heldUntil`; khối vừa gợi ý được giữ chỗ trong bộ nhớ.
- **Gợi ý = khối NHÁP trên Gantt** (user đổi 25/11/2026, bỏ modal bảng duyệt): `suggest` không ghi; frontend tạo cặp sự kiện `"<id>,<id>-main"` / `-cleaning` (cùng dạng khối cân gộp của getEvents, `is_weigh_draft`, màu `#0ea5e9`, trễ CĐ sau = `#4d4b4bff`, tên có ✎, class `fc-weigh-draft`) và đẩy vào `pendingChanges`. `weighAssist.draftEvents` gộp vào `calendarEvents`, CHỈ đổi danh tính khi thêm/bỏ nháp hoặc `events` tải lại (đổi theo từng lần kéo thả sẽ làm FullCalendar nạp lại props, mất kéo thả chưa lưu); vị trí mới nhất đọc từ `pendingChanges`; sau khi thêm/bỏ nháp đặt lại vị trí mọi thay đổi chưa lưu bằng API. 💾 `handleSaveChanges`: `splitChanges` → nháp gửi `/Schedual/weighing/apply` (vệ sinh sai phòng / trước khi cân xong thì đặt ngay sau khối cân), phần còn lại `/Schedual/update` như cũ; ✕ Huỷ thay đổi gọi `clearDrafts`. Bấm đúp nháp không mở hộp thoại sửa (hộp đó lưu ngay qua update). `suggest` nhận `reserved` (khối nháp hiện tại): lô đó không gợi ý lại, phòng giữ chỗ. Khối sớm nhất ngoài khung xem → nút "Xem khối nháp" gọi `handleViewChange(null, 'goto', date)`.
- **Vệ sinh lịch cân bám sát** (user 25/11/2026): `followWeighCleaning(api, updates)` + `placeWeighCleaning()` (export từ plugin WeighAssist) gọi trong `handleGroupEventDrop` (sau bước 3 kiểm overlap, trước bước 4) và `handleEventChange` (`_applyEventChange`): mọi lịch CĐ 1/2 (thật hoặc nháp) bị kéo / kéo dãn → `-cleaning` đặt lại start = end khối cân, cùng phòng, giữ thời lượng VS; kéo riêng VS cũng bị kéo về. Không né ngày nghỉ (sát ngay). Kéo khối NHÁP giữ thời lượng hiện tại (`is_weigh_draft` ghi đè `trueDurMs` tính từ định mức 1 lô); lịch cân thật vẫn tính lại theo định mức như cũ.
- **Nhãn loại cân** (user 25/11/2026): `weighKindClass(event)` (export WeighAssist) gắn class `fc-weigh-kind fc-weigh-kind-{pc|tht|nang|bp|dg}` cho thanh chính CĐ 1/2 trong `eventClassNames`; calendar.css vẽ nhãn ::before ở mép trên trái (🧪 NL PC / NL THT, 💊 Nang rỗng, 🖌️ NL BP, 📦 NL ĐG). Phân loại theo hậu tố `nextcessor_code` (getEvents nay trả `nextcessor_code` cho mọi sự kiện; khối nháp mang `next_stage`); thanh Nhận / Trả phòng (is_running) mang `run_stage_code` + `nextcessor_code` (RoomOccupancyService::planDetails), cố ý KHÔNG đặt `stage_code` để thanh này không lọt vào kiểm tra trùng giờ / lọc theo công đoạn, thiếu thì theo hậu tố tên lịch `w2` ("-Nang Rỗng" / "-Tá dược BP"). ::before an toàn vì huy hiệu ⚖ chỉ gắn vào lô CĐ sau. Modal Nhận phòng (Thực Thi SX) dùng `AppSupportWeighKind::of(stage_code, nextcessor_code)` → `weigh_kind` {label, icon, color} sau tên sản phẩm (26/11/2026); đổi nhãn / màu phải sửa cả WeighKind, weighKindClass và calendar.css.
- **Ghi** (`apply`, nhận thêm `start_clearning`): kiểm lại dòng cân còn `start` null, phòng còn định mức, phòng không có lịch chen/lô giữ phòng; ghi như `store()` + `first_in_campaign=1`, `AHU_group`; lịch sử chỉ khi `submit=1`; `submit=0`; `LeadConfirmation::reset`.
- Test (đọc + ghi rollback): bootstrap, session `production_code/fullName/userName/userGroup/department`, `status()` → `suggest(ids)` → `apply()` trong `DB::beginTransaction()/rollBack()`. PXV1 20/11/2026: 71 lô cần cân, 41 khối, 0,65 s.

### 6.5c. Cân NL Nhiều Lần, Định Mức Riêng Từng Lần (08/12/2026)

User yêu cầu 08/12/2026: một số sản phẩm cân NL cho PC nhiều lần → tách hẳn từng lần cân, **định mức riêng**, **chia tỷ lệ khối lượng**, **PC chờ cân xong tất cả các lần**, PC chia nhiều mẻ thì **mẻ đầu làm mốc**. Đề xuất ban đầu của user (`weight_1_2` + `weight_name_1_1`) được thay bằng dùng lại ô tỷ lệ có sẵn.

- **Khai báo**: `intermediate_category.weight_1` = số lần ("2") hoặc tỷ lệ ("1:1", "3:1") – cơ chế tách đã có sẵn trong `send()` từ trước, trước 08/12 chỉ 1 BTP từng dùng (lô 8571, ngữ nghĩa chia mẻ cũ). `intermediate_category(_history).weight_1_names` = tên từng lần, cách nhau "|" (form BTP tự hiện ô tên khi số lần ≥ 2, JS `renderWeighNames` trong `category/intermediate/dataTable.blade.php`). Form BTP (08/12): ô tick con **Cân 2 lần** (`weight_1_split`, không lưu cột riêng) – không tick thì lưu `weight_1='1'`, tick thì bắt buộc tỷ lệ đúng 2 phần `a:b` (JS + `IntermediateCategoryController::splitRules`, giá trị qua `splitStageValue`; dùng chung cho PC/THT, mục 6.5d); UI chỉ tạo được 1 hoặc 2 lần cân, phía sắp lịch vẫn chạy với N lần. Helper: `app/Support/WeighSplit` (count, name, quotaSuffix, quotaIndex).
- **Gửi kế hoạch** (`ProductionPlanController::send`): dòng cân `code` `<lô>_1_<k>`, `stage_plan.weigh_index = k`, `weigh_name`; `Theoretical_yields` chia tỷ lệ (có sẵn). **Mọi** dòng cân có `nextcessor_code` = mẻ ĐẦU (sub_index 1) của công đoạn sau (PC/THT) – khác các công đoạn khác vẫn nối theo sub_index. `predecessor_code` của PC vẫn chỉ trỏ 1 dòng cân (cột đơn) → mẻ PC_k giữ quy tắc cũ (`firstWhere(sub_index) ?? last`).
- **Định mức**: `quota.weigh_index` (mặc định 1, chỉ có nghĩa với stage 1), nằm trong khóa duy nhất `uq_intermediate_finished_room_stage_code`; `process_code` lần ≥ 2 = `<BTP>_NA_<phòng>_L<k>`. Trang Định mức › Cân NL nhân dòng BTP theo số lần (bảng số `wi`). **Không** dùng định mức lần 1 thay khi lần 2 chưa khai → "Thiếu định mức".
- **Mọi chỗ tra định mức stage 1 phải lọc `weigh_index`** (`WeighSplit::quotaIndex(stage, weigh_index)`): `findQuota()` (store + đổi VS), `getPlanWaiting`/`checkQuotaRoom` (khóa `BTP_stage_index`), `scheduleweight()`, `WeighingAssistService::quotasFor`, `ExcelReportApiController` (join theo phòng), frontend `quotaCodesFor(code, stage, weighIndex)` + `sameWeighIndex()` trong FullCalender.jsx, `ModalSidebar` (khai định mức nhanh gửi `weigh_index`). Sự kiện Gantt mang `weigh_index`, `weigh_name`; `w2` của stage 1 = `weigh_name` nên tiêu đề "…-Cân NL PC2".
- **Gom chung**: `scheduleWeightStage` gom chiến dịch theo `campaign_code` + stage + **weigh_index** (campaign_code gán theo plan_master nên 2 lần cân của 1 lô cùng mã chiến dịch); WeighAssist khóa nhóm `stage.weigh_index`; getEvents không gộp khối cân khác `weigh_index`; `store()` từ chối thả chung các lần cân khác nhau.
- **Cảnh báo Gantt** (`colorEvent` mục 7): PC/THT có predecessor là cân → so với lần cân (cùng `nextcessor_code`) kết thúc muộn nhất, chú thích dùng `weigh_name`. Lõi không dùng cân để đẩy PC (như cũ: cân xếp ngược theo PC).
- **NL1 → NL2 liên tục (10/12/2026)**: user chốt "cùng phòng thì liên tục, khác phòng thì song song cũng được". Lõi công đoạn Cân (`scheduleweight()`): lần k ≥ 2 mà vào CÙNG phòng với lần k-1 (`previousWeighPart`) chỉ nhận đúng mốc `end(k-1) + C1(k-1)` (`contiguousStartAfter` / `contiguousWeighStart`, khe bận thì loại phòng đó); khối k-1 rút vệ sinh xuống VS-I (`shrinkPreviousWeighCleaning` → `setWeighBlockCleaning`). Phòng KHÁC → khe sớm nhất như cũ (có thể song song). Không phòng nào thoả → `$fallback` = khe sớm nhất. `scheduleWeightStage` sắp thêm `plan_master_id`, `weigh_index` để lần 1 có lịch trước lần 2. Cùng đợt sửa lỗi cũ: `$best` lấy thời lượng / C2 / kiểu VS của CHÍNH phòng thắng (trước dùng của phòng cuối vòng lặp). **Thao tác tay + Gợi ý lịch cân (10/12/2026)**: `normalizeWeighContiguity($ids)` (protected, cuối `store()` khi thả stage 1, cuối `update()` với mọi id thay đổi, sau `WeighingAssistController::apply`): với từng cặp (lô, k ≥ 2) lần k cùng phòng lần k-1 → dịch cả khối cân lần k về `contiguousStartAfter` (giữ thời lượng) + rút VS-I lần k-1; khác phòng mà lần k-1 đang VS-I → trả VS-II (C2 định mức). Kéo lần 1 thì lần 2 cùng phòng chạy theo. Dòng đã nộp bị dịch thêm ghi lịch sử 'Cân NL nhiều lần: xếp liền lần trước'. WeighAssist (`WeighingAssistService`): `prevParts` ("pm|k" → khối vừa gợi ý / nháp (FE gửi thêm `end` trong `reserved`) / lịch đã lưu chưa nhận phòng), nhóm sắp `[next_start, weigh_index]`, `previousPartOf()` (mọi lô của khối có lần trước chung 1 khối), `planChunk(..., $prev)` chỉ nhận khe đúng `end + C1` (tạm rút busy lần trước qua `replaceBusy`), không phòng nào → `$fallback`; chọn liền thì khối nháp lần trước (cùng lượt) sửa VS-I ngay, khối đã lưu thì cảnh báo + chuẩn hoá khi lưu; `apply()` bỏ qua trùng với vệ sinh lần cân trước cùng lô.
- DB: SQL `database/sql/2026_12_08_split_weighing.sql` (server chạy tay). Dòng `stage_plan` cũ giữ `weigh_index = 1`.
- Test (rollback): scratch kiểu `send()` lại 1 plan_list sau khi đặt `weight_1='3:1'`; `scheduleAll(selectedStep=CNL)`; `WeighingAssistService::suggest`.

### 6.5d. PC / THT Nhiều Lần (PC1, PC2…; THT1, THT2, THT3…) (08/12/2026, nhiều lần + phòng dùng chung 11/12/2026)

User yêu cầu 08/12/2026 "tương tự như cân" cho PC (stage 3) và THT (stage 4). User chốt: **PC1/PC2 song song**; **THT chờ xong mọi PC**, THT1 → THT2 nối tiếp, ĐH chờ THT cuối; **cả 2 lần cân trước PC1**. **10/12/2026**: PC và THT thành **tuỳ chọn Song song / Nối tiếp theo từng BTP** (mặc định Song song cho cả hai); cân NL luôn song song (liên tục khi cùng phòng, mục 6.5c).

- **Khai báo**: `intermediate_category.prepering` / `blending` = '0' (không có), '1', hoặc tỷ lệ `a:b`; tên lần ở `prepering_names` / `blending_names` ("A|B", cả bảng `_history`). Form BTP: partial `category/intermediate/_stage_fields.blade.php` (dùng chung create/update, `$p` = tiền tố id), ô tick `.split-chk` name `<cột>_split` (`weight_1_split`, `prepering_split`, `blending_split`); JS `refreshStageUi` / `renderSplitNames` trong `dataTable.blade.php`. Server: `splitRules()` (regex `^[1-9][0-9]*:[1-9][0-9]*$`), `splitStageValue()`, `splitNames()`. Ô tên hiện ngay khi tick "2 lần" (luôn 2 ô, placeholder ví dụ từ `data-examples`, kèm % theo tỷ lệ); ô trống → tên mặc định. Sửa BTP: `syncSplitNames()` đổi `stage_plan.weigh_name` của lô đã Gửi chưa xong (`finished = 0`, khớp stage + `weigh_index`, chỉ dòng có `weigh_name`) – đổi tên áp cả lô cũ, đổi số lần thì không.
- **`app/Support/WeighSplit`**: `STAGES` (1 => weight_1, 3 => prepering, 4 => blending: cột tỷ lệ, cột tên, prefix tên mặc định, `mode` = cột tuỳ chọn: null / `prepering_parallel` / `blending_parallel`), `DEFAULT_PARALLEL = true`, `isParallel($category, $stage)` (cân luôn true; cột thiếu / null → mặc định), `siblingQuery($row)` (mọi phần active cùng plan_master + stage + `nextcessor_code`; null khi không phải CĐ tách), `relinkLot($pm, $stage, $parallel)`, `relinkCategory($btp, $stage, $parallel)`, `isSplitStage`, `stageOfColumn`, `name($names, $k, $stage)`, `quotaIndex($stage, $idx)` (stage tách → idx, khác → 1). Hằng `PARALLEL` / `SEQUENTIAL` đã xoá 10/12 – mọi chỗ suy ra song song/nối tiếp từ LIÊN KẾT của dòng, không từ stage.
- **Gửi kế hoạch** (`send()`): mỗi lần 1 dòng `<lô>_<CĐ>_<k>`, `weigh_index = k`, `weigh_name`; yields chia tỷ lệ. Nối theo tuỳ chọn BTP (select thêm `prepering_parallel`, `blending_parallel`; `$isSequentialPart`): **Song song** → mọi phần có predecessor = phần CUỐI CĐ trước, nextcessor = phần ĐẦU CĐ sau; **Nối tiếp** → phần k (k>1) predecessor = phần k-1, phần k (chưa cuối) nextcessor = phần k+1, phần cuối → phần đầu CĐ sau. `predecessor_code` của CĐ sau luôn = phần CUỐI. Ví dụ PC song song + THT nối tiếp: 3_1, 3_2 → 4_1 → 4_2 → 5; THT song song: 4_1, 4_2 (cùng nextcessor 5, 5 trỏ 4_2).
- **Nhóm phần "song song" = theo liên kết**: các dòng cùng plan_master + stage tách + `nextcessor_code` (`WeighSplit::siblingQuery`, FE `splitGroupKey`). Nối tiếp thì mỗi phần có nextcessor khác nhau → nhóm 1 phần → chờ đúng phần trước. Lô cũ (trước 10/12) nối kiểu THT nối tiếp vẫn đúng, không cần sửa dữ liệu.
- **Tuỳ chọn Song song / Nối tiếp (10/12/2026)**: `intermediate_category(_history).prepering_parallel` / `blending_parallel` TINYINT(1) DEFAULT 1 (SQL `database/sql/2026_12_10_split_parallel_option.sql`, đã nối vào `mysql-schema.sql`). Form BTP: radio dưới ô tick "2 lần" (`_stage_fields.blade.php`), badge Song song / Nối tiếp ở bảng (`splitNote`); server `IntermediateCategoryController::splitParallel()` ('0' → 0, khác → 1). Sửa BTP → `WeighSplit::relinkCategory()` cho stage 3, 4: nối lại `predecessor_code` / `nextcessor_code` NỘI BỘ nhóm phần của lô đã Gửi (`plan_list.type = 1`, có `weigh_index > 1`), bỏ qua lô có phần đã `finished` / `actual_start`; KHÔNG xếp lại lịch (lịch cũ có thể hiện lỗi đen → dùng Tự động điều chỉnh lỗi đen / sắp lại); thông báo "Đã nối lại N dòng lịch PC / THT".
- **Lõi** (`SchedualController`): `quotaIndexOf($task)` (lazy đọc weigh_index); `predecessorGroup($predCode)` = `siblingQuery` của dòng trước (lấy `max(end)`); `splitPredecessorPending($task)` hoãn dòng khi còn phần trước trong nhóm chưa có lịch (không áp CĐ trước là 1/2). Chuỗi `sheduleNotCampaing` đi theo `nextcessor_code`: THT song song không được nextcessor trỏ tới → `parallelNextIds($next)` thêm các phần cùng `predecessor_code`; `store()` nhiều công đoạn và `scheduleCampaignBody` dùng `withParallelNextCodes($codes)`. `sheduleNotCampaing` bỏ qua dòng đã có start hoặc còn pending. Mốc = max end nhóm + `waite_time` (cùng stage – THT1→THT2 nối tiếp – không cộng chờ). Room link (PC → THT, `room_links`) áp cho MỌI phần THT song song → thực tế THT1, THT2 vẫn nối nhau trong phòng THT liên kết (đã thấy khi test); THT nối tiếp: THT2 có CĐ trước là THT1 nên không bị room link ép. `scheduleCampaign` tách chiến dịch theo `quotaIndexOf` rồi loại dòng đã xếp / pending. **13 truy vấn quota** đều lọc `weigh_index = quotaIndexOf()`. `store()` (kéo thả) từ chối thả chung các lần khác nhau.
- **Gantt**: `getEvents` w2 = `weigh_name` cho stage 1/3/4 (tiêu đề "…-PC hạt"); `colorEvent` mục 7 so với dòng kết thúc muộn nhất của nhóm phần (cùng `nextcessor_code` của dòng trước). FE (FullCalender.jsx): `SPLIT_STAGES = [1,3,4]`, `splitGroupKey` (mã `<lô>_<CĐ>_<lần>` + `nextcessor_code`) / `splitGroupIndex` (WeakMap cache) / `predecessorEvents` / `isPredecessorPart(pred, succ, allEvents)` theo liên kết (bỏ `PARALLEL_SPLIT_STAGES`), `parallelPredecessorEnd()` cho `calculateFrontendColors`.
- **Tịnh tuyến** (`ScheduleRerouteService`): select thêm `sp.nextcessor_code` (node `next_code`); closure `$splitKey` (mã `^(\d+)_(\d+)_\d+$` + `WeighSplit::isSplitStage` + `next_code`) gom nhóm phần; node có `pred_ids` = cả nhóm → song song: THT chờ mọi PC, ĐH chờ mọi THT; nối tiếp: THT2 chờ THT1, ĐH chờ THT2.
- **WipControl**: `buildInfo` khoá lô có stage 3/4 `weigh_index > 1` (lý do 'PC / THT tách nhiều lần'), plugin không dời lô này.
- **Thao tác tay (10/12/2026)**: `predecessorReadyTimes` (store/update) lấy `MAX(end)` nhóm phần (`$groupEnds` theo pm + stage + `nextcessor_code`, dòng sau đọc `prev_next`), không chỉ dòng predecessor_code trỏ tới. Cảnh báo vi phạm cũng lọc phần cùng `nextcessor_code`. `deActive` xoá lan tỏa qua `deleteCascadeScope($plan)`: stage > CĐ này + cùng stage tách thì `weigh_index >= k` (user 10/12: **xoá PC1 xoá luôn PC2, xoá THT1 xoá luôn THT2**, bất kể song song / nối tiếp; xoá PC2 giữ PC1); `deActiveAll` vẫn theo `stage_code >=`. FE: `isPredecessorPart` / `predecessorEvents` dùng ở 6 chỗ: phát hiện lỗi đen, dựng chuỗi trước/sau và mốc earliestStart (max qua nhóm) của 2 hàm dồn lịch.
- **Giới hạn đã biết**: kéo thả FE chỉ đẩy trong cùng phòng (kéo PC1 trễ không tự đẩy THT1, phải dùng "Tự động điều chỉnh lỗi đen"); LotLinks có thể không vẽ PC1→THT1; lô đã gửi trước 08/12 không đổi.
- DB: thêm `prepering_names`, `blending_names`, SQL nối vào `database/sql/2026_12_08_split_weighing.sql`.
- Test (rollback): lô 13182 (send: link 3_1/3_2 → 4_1 → 4_2 → 5), `scheduleAll` ĐH 1 lô và chiến dịch 2 lô 13167/13169 (PC1/PC2, THT1/THT2 tách chiến dịch, không chồng phòng).

- **Nhiều lần + phòng dùng chung (11/12/2026, nguyên lý v1.12)** – user: "THT tách 3 sự kiện THT1 (TĐN S13) → THT2 (S1 Cán ép) → THT3 (THT S13)". User chốt: **Nối tiếp = mỗi lần 100% cỡ lô** (chỉ nhập số lần), **định mức lần PC / THT chọn được phòng PC + THT**, **S13 cho lô khác chen vào giữa THT1 và THT3; không có lô chen thì VS-I**.
  - `WeighSplit::MAX_PARTS = 5`, `SHARED_ROOM_STAGES = [3, 4]`, `roomStages($stage)`, `crossRoomSuffix($stage, $roomStage)` (process_code thêm `_S<CĐ định mức>` khi phòng khác công đoạn – tránh trùng `quota_process_code_unique`, vd THT1 và PC1 cùng ở S1), `yieldShare($parallel, part, total)` (nối tiếp → [1,1]).
  - Form BTP: nhãn "<CĐ> nhiều lần"; Song song / Cân: regex tỷ lệ 2–5 phần `^[1-9]\d*(:[1-9]\d*){1,4}$`; Nối tiếp: SỐ LẦN `^[2-5]$` (lưu "3" ở cột `blending`), đổi radio tự đổi 1:1:1 ⇄ 3 (JS `isSequentialSplit`, `SPLIT_COUNT_RE`); ô tên hiện 100% mỗi lần; bảng hiện badge "3 lần". Server `splitRules()` theo `splitParallel()`.
  - `send()`: `Theoretical_yields` lần nối tiếp = cả cỡ lô (`yieldShare`); `tank` / `keep_dry` lấy quota đúng `weigh_index`.
  - Định mức (`ProductionQuotaController`): stage 3/4 liệt kê phòng 3 + 4 (phòng công đoạn kia `data-cross`, chỉ bật khi mở từ dòng lần tách – `btn-plus data-split`); `store()` chặn phòng khác công đoạn nếu BTP không tách (≥ 2 lần) và thêm `crossRoomSuffix`; `check_code_room_id` cũng thêm hậu tố. Sidebar Gantt (`ModalSidebar` khai định mức nhanh) dòng có `weigh_name` stage 3/4 → phòng 3 + 4. FE `quotaCodesFor` trả cả `<mã>` và `<mã>_S<CĐ>` (nơi gọi đều lọc thêm stage_code).
  - Lõi: liên kết phòng PC → THT (`room_links`, 2 chỗ: `sheduleNotCampaing`, `scheduleCampaignBody`) KHÔNG áp khi CĐ trước cùng stage (THT2, THT3 nối tiếp). `pullAfterSameLotPart()` (trong `sheduleNotCampaing` sau `skipOffTime`): lịch ngay trước trong phòng là lần PC / THT khác của cùng lô (chưa nhận phòng) → VS-I (C1 quota của lịch đó) và kéo lần này về sau VS-I nếu chỉ chờ phòng. `normalizeSplitRoomCleaning('pre'|'post')`: 'post' rút VS-I khi lịch kế tiếp trong phòng là lần khác cùng lô, trả VS-II (C2) cho VS-I không thuộc chiến dịch mà lịch kế tiếp là lô khác; 'pre' trả VS-II cho VS-I còn khoảng trống ≥ C2 tới lần sau (để lô chen vào thấy đủ VS-II), giữ VS-I khi sát. Gọi: `runScheduleAll` (pre trước `scheduleWithHardDeadlines`, post sau; cả nhánh line), Pass 2 (pre sau max_Step, post trước return), `store()` (pre đầu transaction, post trước commit), `update()` (post + ghi `StagePlanHistory` dòng đã nộp). Xoá cache `roomAvailability` khi có đổi.
  - `deActiveAll` mode resource: mỗi lô xoá từ lịch SỚM NHẤT của lô trong phòng (stage*100 + weigh_index) theo `deleteCascadeScope` – xoá S1 chỉ xoá THT2 → THT3 → sau, giữ PC + THT1 (trước: mọi stage ≥ stage phòng).
  - Nhận / Trả phòng: `RoomOccupancyService::candidateQuery` phòng sản xuất nhận `WeighSplit::roomStages(room.stage_code)` (vẫn chỉ lịch có `resourceId` = phòng). Trang Xác nhận hoàn thành: `yields_batch_qty` theo stage của lịch (trước theo phòng). Gantt giãn lan truyền trong phòng (1c) coi 3 + 4 là một nhóm (`roomFamily`).
  - Test (rollback, `scratchpad/tht3_test.php`): lô 13872 BTP IS000000313 PXV1 – validate (6 phần / "6" / "3:1" khi nối tiếp bị chặn), quota `_NA_84_L2_S4`, BTP không tách chọn S1 cho THT bị chặn; send 4_1 → 4_2 → 4_3 → 5, yields 147.7 mỗi lần; scheduleAll: THT1 S13, THT2 S1, THT3 S13 đúng thứ tự, 7 lô chen ở S13 (VS-II), không chồng giờ S1; bỏ lô chen → post VS-I 30p, pre → VS-II, post → VS-I, lô chen lại → VS-II; THT2 ở S13 (khung trống +150 ngày) → THT1 VS-I, THT2 bắt đầu ngay sau; nhận phòng S1 thấy THT2; xoá theo S1 giữ PC + THT1.
  - Giới hạn: thả lô vào khe giữa THT1 (VS-I) và THT3 bằng tay ngay sát VS-I → lưu xong THT1 trả VS-II có thể chồng lô vừa thả (Gantt báo); đổi Song song ⇄ Nối tiếp ở BTP không cập nhật `Theoretical_yields` lô đã gửi (`relinkCategory` chỉ nối lại); báo cáo theo phòng tính THT2 vào phòng S1 (đúng thực tế).
- **Chỉ xác nhận hoàn thành ở PHẦN CHÍNH (11/12/2026, nguyên lý v1.13)** – user: "lô có PC và THT nhiều lần chỉ cần xác nhận 100% cỡ lô với phần sự kiện có tỷ lệ lớn nhất, các sự kiện con không cần xác nhận hoàn thành". Áp cho stage 3/4 (`WeighSplit::MAIN_PART_STAGES`), Cân NL vẫn xác nhận từng lần.
  - Phần chính `WeighSplit::mainOf()`: `Theoretical_yields` lớn nhất, bằng nhau → `weigh_index` lớn nhất (nối tiếp = lần cuối, song song 1:1 = lần sau cùng) – tôi chọn quy tắc hoà, user chưa duyệt riêng. 100% cỡ lô `fullTheory()`: mọi phần cùng `nextcessor_code` (song song) → tổng; khác (nối tiếp) → của phần chính. `mainParts($pmIds, $stage)` / `mainPartOf($row)` / `isSubPart($row)`.
  - Trang Xác nhận hoàn thành (`SchedualFinisedController`): `index` bỏ sự kiện con, dòng phần chính `Theoretical_yields` = 100% cỡ lô (ô sản lượng mặc định + max), `split_subs` (tên + ✓ nếu xong) → badge "<tên> · 100% cỡ lô" + dòng "Sự kiện con không cần xác nhận…" (`finised/dataTable.blade.php`). `store()`: sự kiện con → 422; phần chính: giới hạn 105% và `yields_batch_qty` theo 100% cỡ lô; khi xác nhận phần chính, sự kiện con đã Trả phòng mà `finished = 0` được hoàn thành theo (dữ liệu trước bản này).
  - Trả phòng (`RoomOccupancyService::releaseLocked`): dòng sản xuất là sự kiện con → `WeighSplit::subPartFinishColumns()` ghi `actual_end` = giờ trả − (end_clearning − start_clearning) lý thuyết (không trước actual_start), `actual_start_clearning` từ đó, `finished = 1` + by/date; KHÔNG ghi `yields` (NULL → không lọt trang Biệt trữ vì lọc `whereNotNull('t.yields')`). Audit 'Trả phòng' thêm `SUB_PART_MARK` + danh sách cột tự ghi; Hoàn tác Trả phòng (`subPartAutoColumns`) gỡ đúng các cột đó (kể cả `actual_start_clearning`, nên không bị chặn "đã ✓✓"). Thông báo trả phòng thêm "sự kiện con "<tên>" tự hoàn thành".
  - Tồn BTP (`WipCoverageService::outputRowOfGroup`, dùng cho WipControl / RoomWip / trang Tồn): công đoạn ra là 3/4 nhiều phần → clone phần chính với `theoretical_yields` = 100% cỡ lô (chọn thêm `sp.weigh_index`); xong thì lấy `yields` của phần chính.
  - Test (rollback, `scratchpad/main_part_test.php`, lô pm 13315 phòng S12 dựng 3 lần nối tiếp): Trả phòng THT1 → finished, actual_end = trả − 30p VS; Hoàn tác gỡ sạch; danh sách chỉ THT3 (684 = cả lô, subs "TĐN ✓, Cán ép"); store THT2 → 422, THT3 106% → 422, 100% → lưu, yields_batch_qty đúng; song song 2:1:1 → phần 1, full 100; 1:1:1 → phần 3, full 90; WIP nối tiếp → dòng lần 3, song song 3:1 → dòng 75% với lý thuyết 100.

### 6.5e. ĐGSC (7) → ĐGTC (10): Online / Offline Theo Phòng ĐGSC (10/12/2026)

User 10/12/2026: "ĐGSC chuyển sang ĐGTC có 2 hình thức: online (song song), offline (ĐGSC xong chuyển ra ĐGTC đóng); khai ở room, sắp lịch thủ công và tự động chạy theo".

- **DB**: `room.secondary_online` TINYINT(1) DEFAULT 1 (1 = Online, 0 = Offline), chỉ có nghĩa ở phòng stage 7. SQL `database/sql/2026_12_10_room_secondary_online.sql`. Khai trong hộp thoại 🔗 Liên kết ĐGSC → ĐGTC (`RoomController::packagingLinks`, radio `secondary_online`), nhãn Online/Offline ở cột "Chuyển sang ĐGTC".
- **`app/Support/PackagingFlow`**: `isOnline($roomId)`, `linkedSecondaryRooms($roomId)` (room_links → phòng stage 10 active), `isPrimaryToSecondary($predStage, $stage)`, `readyTime($pred)` (Online → start, Offline → end; finished dùng actual_*), `onlineRoomIds($dept)`, `flush()` (cache tĩnh theo request).
- **`app/Support/Stage`**: `withinStep($stage, $maxStep)` (10 thuộc phạm vi khi max ≥ 7), `productionStagesUpTo($maxStep)` ([3..max] + 10), `PRODUCTION = [3,4,5,6,7,10]`. Mọi vòng công đoạn của `runScheduleGroups` / Pass 2 / overdue / chen hạn, `$next_stage_code <= max_Step` (3 chỗ: `sheduleNotCampaing`, `scheduleCampaignBody`, `store`) đều đi qua các hàm này. `laterStageStarted` dùng `PRODUCTION`. Lọc `after_parkaging_date`, ratio `percent_parkaging`, tra quota theo `finished_product_code` (`findQuota`, `getPlanWaiting`, `checkQuotaRoom`): `Stage::isPackaging`.
- **Lõi**: khi CĐ trước là 7 và CĐ này là 10 → mốc = `PackagingFlow::readyTime(pred)`, **không cộng `waite_time`** (`sheduleNotCampaing`, `predReadyList` của `scheduleCampaignBody`, `predecessorReadyTimes` của store/update). Phòng: `filterLinkedSecondaryRooms()` giữ khu liên kết với phòng của dòng 7 (rỗng → giữ nguyên). Đệ quy 7 → 10: `chainStartDate()` truyền start (Online) thay vì end. `campaignEarliestStart(..., $leadMinutes)`: ĐGTC trừ thêm `p_time` cho lô N ≥ 1 (không có thì ĐGTC Online trễ đúng p_time - đã gặp khi test). `Auto_scheduler_Stage_Forward(10)` chỉ lấy dòng 10 mà dòng trước đã có lịch / finished (hoặc không có trước).
- **Mã chỉ ĐGTC** (CĐ trước là 5/6): quy tắc thường (end + `waite_time` ĐG).
- **Gantt**: `colorEvent` mục 7: Online lỗi khi 10.start < 7.start (`violation_predecessor_end` = 7.start); Offline lỗi khi 10.start < 7.end (chặt hơn công đoạn thường); màu mặc định / hạn KCS / criticalChecks BB áp cho 10 như 7. `view()` trả `packaging_online_rooms`. FE `isOnlinePackEvents(predEv, succEv)` dùng ở phát hiện "lỗi đen" (forward/backward), 2 hàm dồn lịch (earliestStart = start ĐGSC; latestEnd ĐGSC = start ĐGTC + thời lượng ĐGSC), `calculateFrontendColors` (eventMap có thêm `resourceId`).
- **Tịnh tuyến** (`ScheduleRerouteService`, user 10/12/2026 - tài liệu v1.9): cặp ĐGSC Online / ĐGTC ở khu liên kết **luôn cùng giờ**. `loadGraph` select `plan_master_id` (node `pm`) → `pairOnlinePackaging()` ghép node 7 (phòng `PackagingFlow::isOnline`) với node 10 cùng `pm` ở khu thuộc `linkedSecondaryRooms` (node `partner`; ghép theo pm vì lô con chia thị trường chung code). `successorsOf` thêm partner (cả khi lô gốc là dòng 10). `computeStart` bỏ ràng buộc công đoạn trước khi pred là partner, trả thêm `earliest` (phần tử 4). `propagate`: node có partner → `placePair()`: cả 2 dịch được → start chung = max(computeStart 2 dòng), đặt + `avoidFixedBlocks` lặp tới khi bằng nhau, dòng 10 kết thúc = dòng 7 (vệ sinh dịch theo); partner cố định / `pinned` → start = max(partner.curStart, earliest) + chặn kéo sớm / pushOnly, giữ thời lượng; lý do `pair` ("ĐGSC / ĐGTC Online chạy cùng giờ"). `pinned` = lô gốc quét quá giờ (`runOverdueUnlocked`) để propagate không tính lại nó. Nhận phòng trễ dưới ngưỡng (`$pairSync` trong `runUnlocked`, chỉ TRIGGER_RECEIVE): chỉ đặt partner về giờ Nhận phòng, không lan truyền. Offline / chưa liên kết: như cũ (`constraintFrom` giữ độ lệch gốc). Test (clone SQL + rollback): Nhận phòng ĐGSC trễ 2h / ĐGTC trễ 3h / ĐGSC trễ 15p / quét quá giờ +3h đều giữ cặp cùng giờ.
- **Tịnh tuyến: lỗi đẩy lô tới 2036 (sửa 12/12/2026, không đổi nguyên lý)**: quét quá giờ 11:15 12/12 đẩy 3 lô ĐGSC S52 + ĐGTC SP1-KV7 ~9,2 năm. Lô con chia thị trường chung code (`13326_7`) → `idByCode` giữ id cuối → ĐGTC của lô chính nhận nhầm ĐGSC lô con làm công đoạn trước; với cặp Online + giãn trùng giờ (lịch gốc có lô khác chồng giữa lô chính và lô con) thành vòng tròn, mỗi vòng cộng phần chồng, chỉ dừng ở `maxIterations`. Sửa: `idsByCode` + `predIdFor($code, $pm)` (code trùng → dòng cùng `plan_master_id`); `successorsOf` theo code chỉ trả lô có `pred_ids` chứa id; chốt chặn trong `propagate`: hàng đợi chưa rỗng khi hết vòng hoặc lô dịch > `MAX_SHIFT_SECONDS` (180 ngày) → `Log::error` + trả `[]` (không ghi). Tái hiện bằng clone + rollback: sau sửa lô dịch tối đa ~36 giờ.
- **Khôi phục bản sao lưu + quét phòng đang mở** (user 28/12/2026, không đổi nguyên lý sắp lịch): `restore_schedualer` → `restoreFromBackup` bỏ qua lô có `actual_start`, chỉ ghi lô thật sự khác, ghi `schedualed_by/at`, history 'Khôi phục bản sao lưu <mã>', 1 dòng audit; giữ `RerouteLock` (chờ 20s → 409), rồi `ScheduleRerouteService::rerouteOpenRooms($px, 25s)`; còn `pending` / lỗi → xoá cache `RerouteOverdueBatches::DONE_KEY`. Quét phòng CHƯA quá giờ: `placeHeldOverlaps(..., $pushLater)` đẩy cả lô đứng sau bắt đầu trước giờ dự kiến trả ≥ `HELD_OVERLAP_MIN_SECONDS` (30 phút). Phiên bản lịch sử tra 1 lần bằng `StagePlanHistory::versions()` (bảng không có index stage_plan_id).
- **Khu ĐGTC Nhận / Trả phòng theo ĐGSC** (user 10/12/2026, tài liệu v1.10): cột `room.receive_with_primary` (SQL `database/sql/2026_12_10_room_receive_with_primary.sql`, thêm cột lần đầu thì bật cho stage 10 của PXV1). `RoomOccupancyService::followsPrimary($room)`; `followers($primaryIds)` = dòng 10 cùng `plan_master_id`, chưa xong, ở khu liên kết (`PackagingFlow::linkedSecondaryRooms`) có cờ, phòng ĐGSC `isOnline` (chưa gán phòng → gán khu liên kết đầu). receive / changeProduct / release ghi cùng giờ cho follower (audit `FOLLOW_MARK` ' · theo ĐGSC #<id 7>'), follower đưa vào `rerouteAfter`; undo → `undoFollowers` (tìm audit theo FOLLOW_MARK, gỡ + `undoReroute`); `pendingUndos` bỏ dòng có FOLLOW_MARK. Khu có cờ: `candidateQuery` không có lô SX, receive SX / release khi giữ lô SX / changeProduct ném `followDenied`; card Thực Thi ghi chú, ẩn Trả phòng / Đổi SP / gói đầu / chia TT (BT / sự kiện vẫn nhận). Bật / tắt: **1 công tắc chung cho cả phân xưởng, chỉ Admin thấy** (user 10/12/2026) ở thanh lọc trang Thực Thi Sản Xuất (nút 'ĐGTC theo ĐGSC Online: BẬT / TẮT'), ghi cờ cho mọi khu ĐGTC của phân xưởng (`ProductionExecutionController::packagingFollow`, route execution.packaging_follow, kiểm tra userGroup = Admin ở server). Sau thao tác, `act()` trả thêm `extra` = card các khu ĐGTC liên kết (phòng ĐGSC Online) để JS vẽ lại ngay. **✓ / ✓✓ ở trang Xác nhận hoàn thành** (user 11/12/2026): `SchedualFinisedController::store` lô ĐGSC có `followerOf()` → ghi y hệt actual_end, yields (dòng `yields` cùng start, `stage_plan.yields` = tổng yields của dòng 10), number_of_boxes, note, finished, VS sang dòng ĐGTC, audit có FOLLOW_MARK; danh sách công đoạn trang này thêm '10 Đóng Gói Thứ Cấp' (7 đổi tên 'Đóng Gói Sơ Cấp'). **Sidebar lịch chờ sắp** (`ModalSidebar.jsx`, 11/12/2026): mục '10. Đóng Gói Thứ Cấp' ngay sau '7. Đóng Gói Sơ Cấp' (`stageOrder`), cột / chặn NL-BB / thanh công cụ như stage 7; `getPlanWaiting` nối finished_product_category + product_name cho stage 1..7 và 10 (trước chỉ <= 7 nên dòng 10 mất tên + định mức), title lấy sp.title chỉ với 8, 9; badge Online / Offline cho lô 10 (`attachPackagingMode`: ĐGSC có phòng → isOnline + mã phòng; chưa có → theo phòng định mức ĐGSC: all online / none / mixed 'Online / Offline'). Chặn dưới NL/BB `after_parkaging_date` áp cả stage 10 (`Stage::isPackaging`, 10/12). **Từ 10/12/2026 khu ĐGTC có Nhận / Trả phòng** (user chọn): `RoomOccupancyService::ROOM_STAGES = [1..7, 10]`, `STAGE_GROUPS` thêm 10, `SPLIT_STAGES = Stage::PACKAGING` (Trả phòng chia thị trường như ĐGSC); `ScheduleRerouteService::OVERDUE_STAGES = RoomOccupancyService::ROOM_STAGES` → dòng 10 Nhận/Trả phòng làm lô gốc tịnh tuyến và được quét quá giờ mỗi giờ. Trang Thực Thi (`ProductionExecutionController`, `_room_card`) hiện thị trường / cờ / quy cách theo `Stage::isPackaging`; trang Xác nhận hoàn thành (`SchedualFinisedController`) có tab "10 ĐGTC" (tab công đoạn lấy phòng của chính phân xưởng trước – `own_room` + `unique('stage_code')`, hết tab trùng), `lostSchedule` dùng `Stage::PRODUCTION`. Local: SP1-KV2..16 đang `only_maintenance = 1` nên chỉ SP1-KV1 nhận lô.
- **Cảnh báo Nhận phòng ĐGTC khi ĐGSC chưa nhận** (user 28/12/2026, không đổi nguyên lý sắp lịch): lô 64909 bị khối đen vì khu ĐGTC nhận phòng trước (giờ dòng 10 cố định), phòng ĐGSC quên Trả phòng lô trước nên quét quá giờ chỉ đẩy dòng 7. `RoomOccupancyService::primaryNotReceived($ids10)` (ghép `code` + `plan_master_id`, dòng 7 `finished = 0` + `actual_start` NULL) → `plans()` trả `primary_waiting` {room, online, holding, since}; `_actions_js` hiện nhãn trên lô đang chọn + `confirmPrimaryWaiting()` trước khi gửi (Nhận phòng, Đổi sản phẩm). Chỉ cảnh báo ở trình duyệt, server KHÔNG chặn. **Nhắc trên thẻ phòng ĐGSC** (cùng ngày): `secondaryAhead($roomIds)` gắn `$room->secondary_ahead` trong `attachStates` (dòng 10 có `actual_start` ≥ TRACK_FROM, dòng 7 chưa nhận) → khung `.exec-ahead` ở `_room_card` (ẩn khi `$readonly`), lời nhắc theo trạng thái phòng; thao tác ở khu ĐGTC trả `extra` = card phòng ĐGSC liên kết (`PackagingFlow::linkedPrimaryRooms`).
- **Submit bỏ qua lỗi đen của sự kiện đã Nhận phòng** (user 30/12/2026, không đổi nguyên lý sắp lịch): `SchedualController::sequenceLocked($plan)` = chính công đoạn đã nhận (`actual_start` / finished), hoặc CĐ SAU vi phạm đã nhận (`violation_successor_received`) và không có vi phạm với CĐ trước. `colorEvent` gắn `$plan->sequence_locked`, `getEvents` trả prop `sequence_locked`; `validateSubmit` và `handleSubmit` (FullCalender.jsx) đều bỏ màu `#4d4b4bff` + dòng "⛔ Sai trình tự" (sửa phải sửa cả 2). Gantt vẫn tô đen. Vẫn chặn: CĐ TRƯỚC đã nhận mà công đoạn chưa nhận xếp quá sớm (còn dời được), và các màu đỏ (KCS, NL/BB).
- **Thao tác tay (10/12/2026)**: `store()` nhiều công đoạn trước đây đọc `$firstTask->nextcessor_code` trên MẢNG → luôn 0 → `scheduleCampaign(..., 0)` (mất `leadMinutes` Online, tỷ lệ đóng gói, lô chia thị trường, liên kết phòng THT); nay `data_get`. `update()`: tỷ lệ `percent_parkaging` và tự gỡ `expected_date_change` dùng `Stage::PACKAGING`.
- **User 10/12/2026 (sau): "sắp ĐGSC thì ĐGTC Online cùng giờ; Offline sắp riêng; tự động không sắp ĐGTC có ĐGSC Offline"**:
  - `offlineSecondaryPending($task)`: dòng 10 có công đoạn trước là 7 ĐÃ có phòng và phòng đó Offline → lõi bỏ qua (chặn ở `sheduleNotCampaing` đầu hàm và `reject` trong `scheduleCampaign`, mọi đường gọi – tự động, Pass 2, chen hạn, theo line, xếp nối nhiều công đoạn – đều qua 2 cửa này). Dòng 10 Offline chỉ được xếp bằng thả tay (`store()` không đi qua cửa chặn).
  - `syncOnlineSecondary(array $primaryIds, $reason)`: với mỗi dòng 7 chưa xong có phòng Online → dòng 10 `code = nextcessor_code` **cùng `plan_master_id`** (lô con chia thị trường dùng chung mã, vd 13294_10 có 4 dòng – trước 12/12/2026 lô con có thể kéo nhầm ĐGTC lô chính) (chưa finished, chưa actual_start – mã _10 có thể TRÙNG do dữ liệu nhân bản, đã gặp 8487_10) đặt start/end = y dòng 7, vệ sinh theo quota khu (VS-II → C2, khác → C1; không quota → độ dài vệ sinh của dòng 7), `title_clearning` = của dòng 7. Khu: `linkedSecondaryRooms` (khu đang ở lên đầu, rồi khu có quota), chọn khu đầu tiên không có dòng 10 khác chồng [start, end_clearning) – **bỏ qua các dòng 10 sẽ dời trong cùng lượt mà chưa tới lượt** (giờ trong CSDL còn là giờ cũ; trước 12/12/2026 dời cả chiến dịch bị báo trùng giả / nhảy khu); hết khu trống → khu đầu + cảnh báo. Cảnh báo thật hay gặp: ĐGSC VS-I giữa các lô chiến dịch = 0 phút (vd S48B) nhưng định mức khu ĐGTC VS-I 30 phút → vệ sinh ĐGTC lô trước lấn đầu lô sau. Chưa liên kết → khu đang ở (nếu là stage 10) hoặc khu có quota cùng phân xưởng, không có → cảnh báo. Có lịch sử nếu submit = 1, `LeadConfirmation::reset`.
  - Gọi ở `store()` (thả dòng 7 → id các dòng thả; thả CĐ trước + multiStage → mọi dòng 7 của các plan_master, kể cả lô con chia thị trường) và cuối `update()` (`$allManualIds` + `$syncedPrimaryIds` = mọi id đã ghi, gồm lô kéo theo chiến dịch). Dời riêng dòng 10 không đồng bộ ngược. Trả `secondary_warnings`; FE `showSecondaryWarnings()` hiện sau store / lưu thay đổi / sửa nhanh.
  - **Gantt kéo thả / kéo dãn (user 12/12/2026)**: FE `followOnlineSecondary(api, updates)` / `withSecondaryFollow` (FullCalender.jsx, cạnh `isOnlinePackEvents`) – mỗi thay đổi `-main` của dòng 7 ở phòng `onlineRoomSet` (lô kéo + lô bị giãn lan truyền / Cascade) → sự kiện 10 cùng `code = nextcessor_code` + `plan_master_id` dời cùng giờ ngay trên lịch (khu / vệ sinh tính như server: `roomLinks`, định mức stage 10, khu trống). Gọi ở `handleGroupEventDrop` (sau `followWeighCleaning`) và `handleEventChange` (cả nhánh Cascade). Thay đổi mang cờ `follow_primary`: nằm trong `pendingChanges` để Hủy thay đổi / Ctrl + Z trả về, nhưng `handleSaveChanges` KHÔNG gửi – server `syncOnlineSecondary` đặt lại khi lưu. Sửa nhanh (✏️) gọi thẳng `update()` nên đã đồng bộ ở server từ trước.
  - `getEvents`: `process_code` của sự kiện = `<BTP>_<TP>_<phòng>` cho cả 7 và 10 (trước 12/12/2026 dòng 10 ra `<BTP>_NA_<phòng>` → Gantt không tra được định mức ĐGTC, kéo riêng ĐGTC bị 'Thiếu Định Mức').
  - Sắp lịch TỰ ĐỘNG Online vẫn như cũ (mốc sớm nhất = start ĐGSC, khu bận thì lùi) – chưa ép cùng giờ.
- **ĐGTC Offline – role Offline SP Scheduler + gợi ý + tự đẩy lùi (user 14/12/2026, tài liệu v1.14)**:
  - Phạm vi: dòng 10 có dòng 7 liền trước (`code = predecessor_code` + cùng `plan_master_id`) ĐÃ có phòng và phòng `secondary_online = 0`. User chọn **chỉ Offline** (không gồm mã chỉ ĐGTC, không gồm Online). ĐGSC chưa có phòng → chưa thuộc phạm vi.
  - `App\Services\OfflineSecondaryService`: `status()` (danh sách + state need/planned/pushed/early/running), `eventInfo()` (gắn `offline_sp` = {ready, primary_room_code, rooms, pushed_at} vào sự kiện stage 10 ở cuối `getEvents`), `suggest()` (khu `PackagingFlow::linkedSecondaryRooms`, chưa liên kết → khu có quota; định mức quota stage 10 theo BTP+TP+khu; mốc = `readyOf()` = end ĐGSC (`PackagingFlow::readyTime`); 29/12/2026 ĐGSC chưa ✓✓ mà đã Trả phòng → `actual_end`, đang giữ phòng → `actual_start` + (end − start) theo lịch, không sớm hơn now (cùng thanh ▶ trên Gantt) — dùng chung cho suggest/apply/validateMoves/push; `findSlot` theo ca + ngày nghỉ; nối chiến dịch cùng `finished_product_code` liền sau VS-I lô trước trong cùng lượt gợi ý, lô sau chỉ m_time, `first_in_campaign = 0`), `apply()` (kiểm tra lại khu liên kết, ≥ ready, trùng giờ, phòng đang giữ; ghi submit = 0, xoá `secondary_pushed_at`), `validateMoves()` (dùng ở `update()` và `store()` khi role SP), `clearPushed()` (cuối `update()` cho mọi role), `push()`.
  - **Tự đẩy lùi** `push($production, $primaryIds, $reason)`: dòng 10 Offline chưa Nhận phòng, có lịch, `start < ready` → khe trống liền mạch đầu tiên ≥ ready ở khu đang ở hoặc khu liên kết khác (lấy sớm nhất, khu đang ở thắng khi bằng), giữ nguyên thời lượng SX + khoảng hở + VS, KHÔNG xét ca / ngày nghỉ (như tịnh tuyến dịch trễ), không chồng lịch khác + `heldUntil`; ghi `stage_plan.secondary_pushed_at`, submit = 0 (history nếu đã submit), `LeadConfirmation::reset`. Gọi ở cuối `syncOnlineSecondary()` (→ mọi chỗ store/update gọi sync) và cuối `runScheduleAll` (cả phân xưởng, trả `secondary_warnings`). Chỉ đẩy lùi, không kéo sớm. Tịnh tuyến không gọi push (constraintFrom giữ độ lệch gốc nên ĐGTC Offline đã dịch theo).
  - Role: `App\Support\OfflineSpScheduler` (ROLE 'Offline SP Scheduler', `scope()` = ĐGTC Offline + stage 9 ở khu stage 10) và `App\Support\ScopedScheduler` (lớp gọi chung cho Weighing / Offline SP: kind() 'weigh'|'sp', blocks, hasForeignRoom, scope, coveredIds, deny). Mọi guard trong SchedualController / ValidateSubmitLogic đã đổi sang ScopedScheduler. Middleware `RestrictWeighingScheduler`: ALLOWED chung + WEIGH_ALLOWED / SP_ALLOWED (`pages.Schedual.offlineSp.*`). Khóa TTSX `SchedulingLock::spKey` = "<PX>:SP", chỉ chặn phòng stage 10 (`SP_ROOM_STAGES`); payload `scope = 'sp'`. SQL `database/sql/2026_12_14_offline_sp_scheduler_role.sql` (role id 21 local + cột `secondary_pushed_at`; đã chạy local pms + pms_iqoqoq, server CHƯA).
  - Gantt: `FullCalender.jsx` `scopeKind` ('weigh'|'sp') + `weighOnly` (= có giới hạn phạm vi); `inWeighScope/eventInWeighScope/isOwnRoomStage/scopeMsg` là hàm trong component theo scopeKind. eventAllow role SP: khu trong `offline_sp.rooms`, start ≥ `offline_sp.ready`. Plugin `resources/js/Plugins/OfflineSp` (khuôn WeighAssist): nút Ghép cặp (filterResources đổi `order_by` để phòng ĐGSC Offline nằm trên khu liên kết; role SP tự bật), Danh sách (Dialog DataTable), Gợi ý ĐGTC (khối nháp `is_sp_draft`, id `<id>-main/-cleaning`, lưu qua `/Schedual/offline-sp/apply` trong `handleSaveChanges`). Nhãn treo "📦 Offline" / "⚠ Bị đẩy lùi". 29/12/2026 user: chọn được thanh ĐGSC Offline **đang thực thi / ⏳ Chờ XN** (`running_events`, `is_running`, không vào selectedEvents): server gắn `plan_ids` vào thanh, `eventClick` → `fcLatest.pickRunning` → plugin `toggleRunning` (Map `runPicks`, tô `is-batch-selected` qua `classesFor`, `runPicks` nằm trong `calendarDeps`), `selectionIds` gộp `runPicks`, ☑ Ghép cặp chọn cả thanh còn ĐGTC need, `handleClear` / gợi ý xong gọi `clearRunning`. Trait `App\Services\Concerns\FindsRoomSlots` tách từ WeighingAssistService (findSlot, ca, ngày nghỉ) dùng chung. 15/12/2026 user: Ghép cặp KHÔNG hiện phòng ĐGSC Offline chưa liên kết khu (bỏ nhóm "Chưa liên kết khu ĐGTC").
  - **Thiếu định mức ĐGTC (user 15/12/2026, tài liệu v1.15)**: khu chỉ xếp được khi có quota stage 10 active của BTP + TP (`quotaRooms()`, cache theo BTP|TP; `quotaCheck()` = [khu liên kết có định mức (chưa liên kết → `candidateRooms`), khu liên kết thiếu]). `status()` thêm state `no_quota` (chưa xếp + không khu nào xếp được) + `quota_rooms` / `missing_quota` / `no_quota_reason` / `room_no_quota` (đã xếp vào khu thiếu); `eventInfo()` thêm `no_quota`; `primaryNoQuota(p ids)` → `sp_no_quota` (lý do) gắn vào sự kiện ĐGSC ở `getEvents`. `suggest()` skipped có cờ `quota`; `apply()` từ chối khu thiếu; `validateQuota($changes)` gọi ở `update()` cho MỌI role (chỉ dòng ĐGTC Offline đổi sang khu khác khu đang ở và khu thiếu định mức → 422 + lý do); `push()` chỉ xét khu có định mức, không khu nào có → đẩy tại chỗ + cảnh báo. `store()` vốn đã chặn (`findQuota`). Gantt: trạng thái "⛔ Thiếu định mức" (không tick được), huy hiệu 📦 đỏ (`fc-sp-noquota`), số đếm ⛔ trên nút Danh sách, kết quả Gợi ý mở sẵn lô thiếu định mức; nhãn treo "📦 ĐGTC thiếu định mức" (ĐGSC) / "⛔ Khu thiếu định mức" (ĐGTC). `handleSaveChanges` nay hiện `message` của lỗi 403/422 từ `/Schedual/update` (trước chỉ báo chung "Không thể lưu thay đổi"). Cùng ngày: chọn nhầm khối ĐGTC Online (Azicine ở SP2-KV15, ĐGSC S84 Online) → nút Gợi ý vẫn đếm 4 lô rồi báo "Không có lô ĐGTC nào để xếp" không lý do → `selectionIds` chỉ lấy ĐGSC ở phòng không thuộc `onlineRoomSet` / ĐGTC có `offline_sp`; `suggest()` thêm `outOfScope()` giải thích id không phải ĐGTC Offline (ĐGTC Online theo ĐGSC …, chỉ ĐGTC, phân xưởng khác, ĐGSC chưa có phòng). Cùng ngày user bỏ nút **Danh sách** (component OfflineSpList, showList/listSelection/gotoLot): số đếm ⚠ (pushed/early) và ⛔ (no_quota/room_no_quota) chuyển vào nút Ghép cặp; `status()` chỉ còn nạp khi bật Ghép cặp. Lý do "đã có lịch ĐGTC" ghi khu + giờ.
  - Test (rollback, PXV1 local 19 lô Offline): gợi ý 18 khối (Bicimax S63 → KV15/KV16 ngay lúc ĐGSC xong; Mefenamic S94 nối chiến dịch KV6B), apply lặp bị từ chối, update sai khu / trước ĐGSC → 403, Schedualer dời ĐGSC +2 ngày → ĐGTC tự sang KV16 lúc ĐGSC xong + cảnh báo.
- **Giới hạn đã biết**: Online chỉ đặt MỐC SỚM NHẤT = start ĐGSC; khu ĐGTC bận thì ĐGTC lùi (chưa tìm khe chung cho cả 2 phòng). WipControl, Lot links chưa biết Online (đi theo end như cũ). `createAutoCampain` có lặp cả 10 (campaign theo plan_master nên không đổi kết quả).
- Test (rollback): 13540_7 S48C → 13540_10 SP1-KV3 (Online cùng start/end, Offline start = end 7); chiến dịch 3 lô 12890-12892 (dòng 10 tạo tạm) S48B → SP1-KV2 khớp từng lô; màu Gantt Online xanh / Offline lỗi đen.

### 6.5f. In Bao Bì (11) – Công Đoạn Phụ Trước ĐGSC (28/12/2026, sửa 29/12/2026, tài liệu v1.19)

**User chốt 28/12/2026:** in BB độc lập với Bao phim; mỗi lô in một lần; tổ ĐGSC in; chỉ áp dụng lô mới gửi; cả 5 phân xưởng; phòng phải có cờ **Phòng in BB** mới khai được định mức; In BB trước ĐGSC **1 → 7 ngày, ưu tiên 1 ngày**; xoá ĐGSC thì xoá In BB; sắp / dời tay ĐGSC thì In BB xếp / dời theo; In BB sau ĐGSC thì tô đen.

**User chốt 29/12/2026:** (1) mỗi lô chính chỉ MỘT dòng in dù có chia lô; (2) hết chỗ trong khung 1 → 7 ngày thì xếp ngoài khung (sớm hơn 7 ngày). User gọi công đoạn này là **"in nhôm"**.

- **Lô chia thị trường (29/12)**: lô chính và lô chia chung code `<pm>_7`, chung một dòng `<pm>_11` thuộc lô chính (lô chính không tick mà lô chia có tick → thuộc lô chia đầu tiên có tick để đúng định mức, do tôi chọn). In trọn lô: KHÔNG nhân `percent_parkaging` (dùng `Stage::isPackaging`, không dùng `isByProduct`, khi nhân tỷ lệ). Mốc tính là ĐGSC bắt đầu SỚM NHẤT trong nhóm (lô chia thường đóng gói trước lô chính). Xoá lịch in chỉ khi mọi ĐGSC của nhóm hết lịch.

- **Dữ liệu**: `finished_product_category.print_packaging` (tick ở danh mục TP) → `ProductionPlanController::send()` sinh thêm dòng `stage_code = 11`, `code = <pm>_11`, `predecessor_code = NULL`, `nextcessor_code = <pm>_7`. Dòng ĐGSC vẫn trỏ `predecessor_code` về công đoạn trước thật (Bao phim...), KHÔNG trỏ về 11 → mọi chỗ cần ràng buộc In BB → ĐGSC phải tra theo `nextcessor_code` của dòng in = `code` ĐGSC, KHÔNG theo `plan_master_id` (lô chia khác `plan_master_id`). Lô gửi trước đó không có dòng 11.
- **Phòng**: `room.print_packaging = 1`, phòng vẫn giữ `stage_code = 7`. Định mức `quota.stage_code = 11`, `process_code = <BTP>_<TP>_<phòng>_11`. Bỏ cờ phòng bị chặn khi còn định mức / lô in chưa xong. KHÔNG thêm 11 vào bảng `stages`.
- **`App\Support\Stage`**: 11 lớn hơn 7 và 10 nhưng KHÔNG đứng sau chúng. `MAX(stage_code)` xét tiến độ lô phải bỏ `Stage::NOT_PROGRESS`; so sánh `stage_code > 7` / `>= 8` phải xét riêng 11 (`isNotLot()` thay cho `>= 8`).
- **`App\Services\PrintPackagingScheduler`** (trait `FindsRoomSlots`; `LEAD_MIN` = 1 ngày tính từ giờ in XONG, `LEAD_MAX` = 7 ngày tính từ giờ BẮT ĐẦU in, đều so với giờ bắt đầu ĐGSC): xếp LÙI từ mốc 1 ngày, chọn phòng in được muộn nhất; không sớm hơn hiện tại / ngày bắt đầu sắp / Ngày có đủ BB; theo ca, tránh ngày nghỉ và mọi lịch trong phòng; lô cùng chiến dịch + cùng TP in liền nhau (VS-I, cuối VS-II), không vừa thì chia đôi dần. Hai lượt: lượt 1 mọi lô trong khung 1 → 7 ngày; lượt 2 các lô hết chỗ được sớm hơn 7 ngày, gần ĐGSC nhất có thể. Chỉ khi không còn chỗ nào trước mốc 1 ngày (vd không đủ 1 ngày để in) mới giữ hiện trạng + trả cảnh báo.
  - `run()` – tự động: lô chưa có lịch, In BB kết thúc sau ĐGSC, hoặc ĐGSC vừa đổi giờ mà In BB ra ngoài khung. Gọi qua `schedulePrintPackaging()` cuối `runScheduleAll` (khi sắp tới ĐGSC), nhánh sắp theo line phòng ĐGSC, Pass 2; và cuối `WipThrottleService::run`.
  - `follow()` – thủ công: cuối `store()` / `update()`; bỏ qua dòng In BB người dùng tự kéo trong cùng lần lưu.
  - `clearOrphans()` – ĐGSC mất lịch thì xoá lịch In BB (trừ lô đã Nhận phòng / hoàn thành). Gọi sau khi xoá ở `deActive()` / `deActiveAll()` (kể cả khi In BB nằm trước ngày xoá); `deleteCascadeScope()` không còn gồm 11.
  - Phải chụp `primaryStarts()` TRƯỚC khi đổi lịch để biết ĐGSC nào vừa đổi giờ. Cảnh báo trả về là `print_warnings`.
- **ĐGSC chừa thời gian in** – `printPackagingReady()` (dùng ở `sheduleNotCampaing` và `scheduleCampaignBody`): ĐGSC sớm nhất = In BB xong + 1 ngày; In BB chưa có lịch → max(ngày bắt đầu sắp, Ngày có đủ BB) + thời gian in nhanh nhất + 1 ngày. Chưa có định mức In BB thì không ràng buộc, chỉ cảnh báo.
- **Màu**: In BB kết thúc sau giờ bắt đầu ĐGSC → đen cả hai khối; ĐGSC có lịch mà In BB chưa có → báo thiếu lịch In BB.
- **Tịnh tuyến**: `ScheduleRerouteService::linkPrintPackaging()` nối dòng 11 vào `pred_ids` của mọi ĐGSC cùng code: in trễ thì ĐGSC lùi. Không giữ khoảng 1 ngày khi tịnh tuyến, chỉ giữ thứ tự.
- **Báo cáo**: In BB hiện là hoạt động của phòng ĐGSC nhưng KHÔNG cộng sản lượng (Ngày / Tuần / Tháng / OEE), không tính tồn BTP.
- **Do tôi chọn, chờ user duyệt**: tính mốc 1 ngày từ giờ in xong; gom in theo chiến dịch + TP; ĐGSC lùi để chừa thời gian in.
- **Đã test bản 29/12** (trên bản sao CSDL): gửi kế hoạch chia lô, sắp / kéo / xoá tay (cả nhóm chia lô), hết chỗ → sớm hơn 7 ngày, Nhận / Trả phòng, tịnh tuyến, báo cáo. Trọn lượt PXV1 (107 lô có In BB, 27 nhóm chia): 96 trong khung, 4 sớm hơn 7 ngày (ĐGSC ngay sau nghỉ Tết 08–14/02/2027), 5 không kịp in → đều có cảnh báo, 2 lô ĐGSC đã quá giờ từ trước nên không xếp in; 0 lô in sau ĐGSC, 0 trùng giờ. PXTN 35 lô: 31 trong khung, 4 cảnh báo; Kiểm soát tồn 2 vòng: 34 trong khung, 1 cảnh báo.
- Lô (hoặc nhóm chia) có ĐGSC đã quá giờ bắt đầu / đã nhận phòng / đã xong: `lots()` bỏ qua, KHÔNG xếp in và KHÔNG cảnh báo (bao bì phải có rồi).
- Đã sửa 29/12: `scheduleLine()` phải dùng `sp.order_by_line` (bảng nối `prev` cũng có cột này → SQL 1052); `stage_plan_bkc.required_room_code` nới lên varchar(50) bằng bảng lịch (trước là 20 → sao lưu PXTN lỗi 1406), `campaign_code` của `stage_plan_bkc` và `stage_plan_history` nới 20 → 100, server chạy `database/sql/2026_12_29_stage_plan_bkc_required_room_code.sql`.

### 6.6. Quyết Định Của Người Dùng – KHÔNG Làm Lại

| Ngày | Đã thử / đề xuất | Quyết định |
| --- | --- | --- |
| 08/10/2026 | Tự tách chiến dịch trễ hạn thành 2 trong lõi (`trySplitCampaign`, mã `_S`) | **Gỡ hẳn. Không tách chiến dịch trong lõi.** |
| 08/10/2026 | Plugin Drum–Buffer–Rope (sắp ngược PC/THT/ĐH theo BP/ĐG) | **Gỡ hẳn**, kiểm soát BTP kém. Không đề xuất sắp ngược kiểu này. |
| 08/10/2026 | Phương án 1: chỉ đổi thứ tự trong nhóm bán thành phẩm theo hạn | Người dùng chọn **phương án 2** (chen + sắp lại, mục 6.1). |
| 10/2026 | Checkbox "cho phép vi phạm" 7 ngày NL/BB trong plugin | **Bỏ**: 7 ngày luôn là hạn cứng. |
| 08/10/2026 | Dòng "Khả thi / Không khả thi" trên modal kết quả BTP | Bỏ. |
| 05/11/2026 | Ưu tiên giữ khuôn đang lắp / giới hạn thay khuôn cho khuôn ĐH | **Không cần**. Khuôn ĐH chỉ chống trùng. |
| 10/12/2026 | PC song song / THT nối tiếp cố định theo công đoạn (`PARALLEL`/`SEQUENTIAL`) | **Tuỳ chọn theo BTP** (mặc định Song song). Xoá phần k xoá luôn phần ≥ k. NL: cùng phòng liên tục, khác phòng song song. |
| 11/12/2026 | Nối tiếp chia khối lượng theo tỷ lệ; phòng định mức chỉ cùng công đoạn; giữ phòng S13 giữa THT1 và THT3 | **Nối tiếp = 100% cỡ lô mỗi lần (nhập số lần 2–5)**; lần PC / THT chọn được phòng PC + THT; **cho lô khác chen vào**, không chen thì VS-I. |
| 14/12/2026 | Role ĐGTC Offline gồm cả mã chỉ ĐGTC; ĐGSC dời trễ chỉ cảnh báo | **Chỉ ĐGTC sau ĐGSC Offline**; ĐGSC dời trễ → **tự đẩy lùi** ĐGTC (đánh dấu xem lại); role được Sự Kiện Khác ở khu ĐGTC. Công thức gợi ý (nối chiến dịch cùng TP, push không xét ca / ngày nghỉ, xét cả khu liên kết khác) là tôi chọn. |
| 11/12/2026 | Xác nhận hoàn thành từng lần PC / THT (song song theo tỷ lệ, nối tiếp mỗi lần 100%) | **Chỉ phần chính (lớn nhất, hoà → lần sau cùng) xác nhận 100% cỡ lô**; sự kiện con tự hoàn thành lúc Trả phòng, không ghi sản lượng. Quy tắc hoà + ước actual_end = trả phòng − VS lý thuyết là tôi chọn. |

### 6.7. Bẫy Đã Gặp

- **DB local là dữ liệu thật**: test ghi phải trong transaction + rollback. Migration mới chạy bằng `--path` (bảng migrations từng lệch; local hết Pending từ 09/12/2026, server chưa kiểm tra). Từ 09/12/2026 mọi migration cũ đã gộp vào `database/schema/mysql-schema.sql` (chỉ nạp khi DB mới tinh); migration mới vẫn tạo trong `database/migrations`.
- **`stage_plan_history` (~150k dòng) không có index `stage_plan_id`**: tra version từng dòng là quét cả bảng → luôn tra một lần cho cả nhóm id (xem `RoomSequencer::$historyVersion`, `MaintenanceShiftService`).
- **Vệ sinh kéo qua ngày nghỉ đè lô sau**: lô lẻ chèn vào khe ngay trước một chiến dịch, `end_clearning` bị kéo dài qua ngày nghỉ, lấn lô kế tiếp (1–3 cặp mỗi lần chạy PXV1). Lỗi cũ của lõi, chưa sửa.
- **`skipOffTime($time, $offDates, $roomId)`**: `$busyList = $this->loadRoomAvailability(...)` nhận `void` → phần kiểm tra phòng bận trong hàm này không chạy; chỉ ngày nghỉ có tác dụng.
- **Lịch lý thuyết có sẵn chồng giờ** (~234 cặp/30 ngày) – đừng coi mọi chồng giờ là lỗi mới; so trước/sau.
- **Carbon 3 `createFromTimestamp` trả UTC** – dùng `date()`/`strtotime()` hoặc set timezone.
- **Xoá lịch làm lô đã hoàn thành mất phòng**: mọi update đặt `resourceId = null` trên `stage_plan` phải lọc `finished = 0` + `actual_start IS NULL` (mất phòng → Lịch sử sản xuất hiện "-", phòng hiện Sẵn sàng dù lô còn trong phòng). Trước 06/10/2026 `deActiveAll` không lọc → 24/08/2026 một lần xoá ở PXV1 làm 1.763 lô đã xong mất phòng (dữ liệu chưa khôi phục; `stage_plan_history` còn phòng cũ). Pass 2 thêm lọc 13/10/2026.
- **`where('campaign_code', $x)` với `$x = null` thành `IS NULL`**: gom theo chiến dịch phải bỏ dòng không có chiến dịch, và nhóm `orWhere` rỗng bị Laravel bỏ đi (lấy hết bảng) → kiểm tra rỗng trước (`deActiveAll`, 13/10/2026).

### 6.8. Cách Test

- `scratch/hard_deadline_test.php [PXV1]`: trong transaction, `deActiveAll` (xoá lịch từ now) → `scheduleAll` → in thời gian, `hard_deadline`, chỉ số (đè giờ, sai thứ tự, ĐG trễ ngày cần hàng, trễ hạn PC..ĐG), số BT-HC-TI đã dời / còn bị đè, vi phạm 5 mốc → ROLLBACK.
  - `RERUNS=0` tắt chen theo hạn; `NOSKIP=1` tắt chiến dịch xuyên BT; `OV=1` in cặp đè giờ; `ROOM=<id>` in lịch phòng; `WATCH=<plan_master_id>`.
- Session test cần: `production_code`, `fullName`, `userId`, `department`, `userGroup`.
- Sau test kiểm tra: `stage_plan where schedualed_by like 'TEST%'` = 0 và `information_schema.innodb_trx` rỗng.

