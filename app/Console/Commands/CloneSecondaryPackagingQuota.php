<?php

namespace App\Console\Commands;

use App\Services\SecondaryPackagingQuotaService;
use Illuminate\Console\Command;

/**
 * Nhân bản định mức ĐGSC (7) sang ĐGTC (10) theo liên kết phòng ĐGSC → ĐGTC (xem SecondaryPackagingQuotaService).
 * Chạy tay một lần khi tách công đoạn Đóng gói; chạy lại chỉ thêm dòng còn thiếu.
 */
class CloneSecondaryPackagingQuota extends Command
{
    protected $signature = 'pms:clone-dgtc-quota
                            {--department= : Chỉ một phân xưởng (PXV1, PXV2, PXDN, PXTN, PXVH)}
                            {--dry-run : Chỉ đếm, không ghi CSDL}';

    protected $description = 'Nhân bản định mức ĐGSC (stage_code 7) thành định mức ĐGTC (stage_code 10) theo liên kết phòng';

    public function handle(SecondaryPackagingQuotaService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $r = $service->cloneFromPrimary($this->option('department') ?: null, null, $dryRun);

        $this->line(sprintf('Liên kết ĐGSC → ĐGTC đang dùng: %d', $r['links']));
        $this->line(sprintf('Dòng định mức ĐGSC ở phòng có liên kết: %d', $r['sources']));
        $this->line(sprintf('Dòng ĐGTC cần có: %d (trong đó %d dòng có nhiều phòng ĐGSC nguồn → lấy m_time dài nhất)', $r['candidates'], $r['conflicts']));
        $this->line(sprintf('Đã có sẵn (bỏ qua): %d', $r['existing']));
        foreach ($r['by_department'] as $dep => $n) {
            $this->line(sprintf('  %s: %d dòng', $dep, $n));
        }
        $this->info(sprintf('%s %d dòng định mức ĐGTC.', $dryRun ? '(chạy thử) Sẽ tạo' : 'Đã tạo', $r['created']));

        return self::SUCCESS;
    }
}
