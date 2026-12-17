<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('notify:unscheduled-batches')->dailyAt('08:00');
Schedule::command('notify:validation-sampling')->dailyAt('08:00');

// Chốt tồn bán thành phẩm đúng đầu ngày công 06:00
Schedule::command('wip:snapshot-coverage')->dailyAt('06:00')->withoutOverlapping();

// Đồng bộ danh sách nhân sự từ eO2 PMS về `employees` + `employee_assignments`.
//
// Chạy nền vì máy chủ nguồn mất ~9.5s (PXTN) đến ~88s (PXV1) mỗi request —
// không thể để trong luồng đăng nhập. Đặt 05:00, trước giờ vào ca sáng, để cả
// ngày làm việc dùng chung một ảnh chụp nhân sự nhất quán.
//
// MỘT lượt mỗi ngày là đủ, và cố ý chỉ một: lượt này vừa thêm người mới vừa
// VÔ HIỆU HOÁ người không còn trong roster eO2, nên chạy nhiều lần trong ngày
// khiến số liệu đổi giữa chừng trong lúc người dùng đang xếp lịch.
//
// appendOutputTo: sự cố tháng 8/2026 (lịch không chạy suốt 3 tuần, bảng
// `employees` đứng yên mà không ai hay) là do lượt đồng bộ không để lại dấu vết
// nào khi nó KHÔNG chạy. File log riêng cho phép kiểm tra bằng một lệnh `tail`:
// không thấy dòng của hôm nay nghĩa là cron đã chết.
Schedule::command('employees:sync-roster')
    ->dailyAt('05:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-roster.log'));

// Ngày nghỉ công ty (`off_days`) lấy từ cờ `is_holiday` của API eO2, 6 tháng tới.
// Màn hình nhập tay đã bỏ từ 06/11/2026. Chỉ 1 request nhẹ (~25KB) tới `range`,
// đặt 05:30 để cách xa lượt `employees:sync-roster` (05:00) và `shifts:warm-cache`
// (05:55) cũng gọi `range`.
Schedule::command('offdays:sync')
    ->dailyAt('05:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-offdays.log'));

// Nạp sẵn cache lịch trực cho trang Lịch công tác.
//
// Chạy mỗi giờ trong khung giờ làm việc, ngắn hơn `shiftapi.cache_ttl` (2h) nên
// cache luôn được làm mới trước khi hết hạn -> người dùng đọc cache chứ không
// gọi API, vừa nhanh vừa không dội request làm eO2 trả HTTP 429.
//
// CHỈ tháng hiện tại: đo thực tế cho thấy nạp 2 tháng × 7 bộ phận trong một
// lượt liền mạch là vượt hạn mức của eO2 và bị chặn từ giữa chừng. Tháng kế
// tiếp ít người xem nên tách sang một lượt riêng lúc 21:00, ngoài giờ làm việc.
//
// withoutOverlapping: eO2 quy định hai lần gọi `overtime` cách nhau 5 phút
// (`shiftapi.overtime_gap`), mỗi bộ phận một lần (PXV1 hai lần vì gộp Kho) nên
// lượt 1 tháng kéo dài ~45 phút, lượt 2 tháng lúc 00:00 ~90 phút.
// Ba mốc bám theo nhịp làm việc: trước ca sáng, đầu giờ chiều, và cuối giờ
// chiều. Khoảng cách lớn nhất giữa hai lượt là 8 giờ (16:00 -> 00:00), nên
// `shiftapi.cache_ttl` phải dài hơn con số đó, nếu không cache sẽ nguội giữa
// chừng và người dùng lại phải chờ API.
Schedule::command('shifts:warm-cache')->dailyAt('05:55')->withoutOverlapping();
Schedule::command('shifts:warm-cache')->dailyAt('12:00')->withoutOverlapping();
Schedule::command('shifts:warm-cache')->dailyAt('16:00')->withoutOverlapping();

// Nửa đêm nạp thêm tháng kế tiếp. Lượt này nặng gấp đôi (14 lượt con thay vì 7)
// nên đặt vào lúc không ai dùng và eO2 rảnh nhất.
Schedule::command('shifts:warm-cache --months=2')->dailyAt('00:00')->withoutOverlapping();

// Tịnh tuyến lô quá giờ chưa Nhận phòng (user yêu cầu 26/11/2026): phân xưởng đang bật công tắc tịnh tuyến, lô có giờ bắt
// đầu lý thuyết đã qua từ 30 phút (trong 2 ngày gần nhất) mà chưa Nhận phòng, ở phòng đang KHÔNG mở (không có lô / lịch BT
// đã Nhận phòng chưa Trả phòng), được dời tới giờ quét, lô sau CHỈ đẩy lui.
// Mỗi giờ quét 1 lần (đầu giờ); gọi mỗi 15 phút để lượt nào trùng khóa (sắp lịch thủ công / Khóa TTSX, sắp lịch tự động,
// Nhận / Trả phòng chưa xong) thì thử lại sau 15 phút — lệnh tự bỏ qua khi giờ này đã quét xong. Nhật ký riêng để kiểm tra
// cron còn chạy.
// Danh Mục › API (17/12/2026): mã RA + công thức NL hiện hành từ MMS (chỉ đọc MMS, ~1 giây/lượt). Mỗi lượt ghi
// 1 dòng api_sync_log (màn hình hiện "Đồng bộ lần cuối"); nút "Đồng bộ MMS" chạy cùng lệnh khi cần ngay.
Schedule::command('api:sync-mms')
    ->hourly()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-api-mms.log'));

Schedule::command('reroute:overdue')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/reroute-overdue.log'));
