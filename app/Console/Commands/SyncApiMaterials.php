<?php

namespace App\Console\Commands;

use App\Support\ApiMmsSync;
use Illuminate\Console\Command;

/**
 * Đồng bộ Danh Mục › API từ MMS (mã RA + công thức NL hiện hành) - xem App\Support\ApiMmsSync.
 * Lịch: mỗi giờ (routes/console.php), log storage/logs/sync-api-mms.log.
 */
class SyncApiMaterials extends Command
{
    protected $signature = 'api:sync-mms';

    protected $description = 'Đồng bộ Danh mục API (mã RA của MMS) và công thức NL hiện hành từ MMS';

    public function handle(): int
    {
        $started = microtime(true);
        try {
            $s = ApiMmsSync::run('Tự động', true);
        } catch (\Throwable $e) {
            $this->error(now()->format('Y-m-d H:i:s') . ' LỖI: ' . $e->getMessage());

            return self::FAILURE;
        }

        if (! empty($s['busy'])) {
            $this->warn(now()->format('Y-m-d H:i:s') . ' Bỏ qua: đang có lượt đồng bộ khác.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            '%s OK %.1fs | mã RA %d (mới %d, đổi %d, mất %d) | công thức %d (mới %d, đổi %d, mất %d) | API chưa phân loại vào BTP: %d',
            now()->format('Y-m-d H:i:s'), microtime(true) - $started,
            $s['ra_total'], $s['ra_new'], $s['ra_changed'], $s['ra_missing'],
            $s['bom_total'], $s['bom_new'], $s['bom_changed'], $s['bom_removed'],
            count($s['unclassified_links'])
        ));

        return self::SUCCESS;
    }
}
