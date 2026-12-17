<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Ghi Lịch công tác (bảng assignments) để nhiều người lưu cùng lúc không bị
 * "1213 Deadlock found when trying to get lock".
 *
 * Kiểu ghi cũ: trong một giao dịch, chạy UPDATE assignments SET active = 0
 * WHERE deparment_code = ? AND start thuộc ngày ... rồi INSERT các ca mới.
 * Ở mức REPEATABLE READ, câu UPDATE quét theo chỉ mục (deparment_code, start)
 * nên khoá cả khoảng chỉ mục của ngày đó, kể cả các khe trống (gap lock), dù
 * chỉ sửa đúng một phòng. Hai người lưu cùng lúc hai phòng của cùng phân xưởng,
 * hoặc hai ngày liền nhau, đều giữ khoá khe của nhau rồi cùng INSERT vào khe
 * đó, nên MySQL phải huỷ một bên. Trang Bảo Trì còn nặng hơn: câu UPDATE không
 * lọc ngày nên khoá toàn bộ bản ghi của EN/QA.
 *
 * Cách ghi ở đây:
 *  - run(): giữ một khoá tên (GET_LOCK) theo phân xưởng + ngày, nên các lần lưu
 *    cùng ngày của một phân xưởng chạy lần lượt. Lần sau đọc được dữ liệu lần
 *    trước vừa ghi, giữ đúng quy tắc người lưu sau thắng. Giao dịch được thử lại
 *    tối đa 3 lần nếu vẫn đụng deadlock với chức năng khác.
 *  - deactivate() / deleteRows(): lấy id bằng SELECT thường (đọc ảnh chụp,
 *    không khoá) rồi UPDATE/DELETE theo khoá chính. Như vậy chỉ khoá đúng những
 *    dòng cũ, không khoá khe, và INSERT của người khác không phải chờ.
 */
class AssignmentWrite
{
    /** Số giây chờ khoá tên trước khi báo người dùng thử lại */
    public const LOCK_TIMEOUT = 20;

    /** Số lần chạy lại giao dịch khi MySQL báo deadlock */
    public const ATTEMPTS = 3;

    /**
     * Chạy $callback trong giao dịch, giữ khoá tên theo phân xưởng + ngày công tác.
     *
     * @return mixed Kết quả của $callback
     */
    public static function run($dept, $date, Closure $callback)
    {
        $dept = (string) $dept;
        $date = (string) $date;
        $lockName = 'pms_assign:' . md5($dept . '|' . $date);
        $got = DB::selectOne('SELECT GET_LOCK(?, ?) AS l', [$lockName, self::LOCK_TIMEOUT]);
        if ((int) ($got->l ?? 0) !== 1) {
            throw new RuntimeException("Đang có người khác lưu Lịch công tác {$dept} ngày {$date}, vui lòng lưu lại sau ít giây.");
        }

        try {
            return DB::transaction($callback, self::ATTEMPTS);
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS l', [$lockName]);
        }
    }

    /**
     * Đặt active = 0 cho các dòng assignments khớp $query mà không khoá khoảng chỉ mục.
     */
    public static function deactivate(Builder $query): int
    {
        return self::byIds($query, fn (Builder $q) => $q->update(['active' => 0, 'updated_at' => now()]));
    }

    /**
     * Xoá các dòng khớp $query (bảng có cột id) mà không khoá cả bảng hay khoảng chỉ mục.
     */
    public static function deleteRows(Builder $query): int
    {
        return self::byIds($query, fn (Builder $q) => $q->delete());
    }

    private static function byIds(Builder $query, Closure $apply): int
    {
        $ids = (clone $query)->pluck('id')->all();
        $affected = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $affected += $apply(DB::table($query->from)->whereIn('id', $chunk));
        }
        return $affected;
    }
}
