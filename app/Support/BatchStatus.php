<?php

namespace App\Support;

/**
 * Trạng thái tiến độ của 1 lô (plan_master) ở Kế Hoạch Sản Xuất Tháng / Theo Dõi Thẩm Định.
 * Suy từ công đoạn cao nhất đã hoàn thành (MAX stage_code finished, bỏ Bảo Trì 8)
 * so với công đoạn cuối của lô (MAX stage_code active).
 *
 * 15/12/2026, sau khi tách Đóng Gói:
 * - ĐGSC (7) xong mà ĐGTC (10) chưa xong → "Đã ĐGSC", vẫn CHƯA hoàn tất.
 * - Hoàn tất đóng gói = "Đã ĐGTC": xong CĐ 10, hoặc xong CĐ 7 khi lô không có dòng ĐGTC.
 * - Lô chỉ làm tới BTP (công đoạn cuối < 7) đã xong hết → "Hoàn Tất".
 */
final class BatchStatus
{
    public const CANCELLED = 'Hủy';
    public const NOT_STARTED = 'Chưa làm';
    public const PRIMARY_PACKED = 'Đã ĐGSC';
    public const PACKED = 'Đã ĐGTC';
    public const INTERMEDIATE_DONE = 'Hoàn Tất';

    /** Trạng thái đã khép lại: không tính vào "Kế hoạch chưa hoàn tất đóng gói" */
    public const CLOSED = [self::PACKED, self::INTERMEDIATE_DONE, self::CANCELLED];

    /** Công đoạn vừa xong → trạng thái (cũng là cột của bảng thực tế theo tháng) */
    public const BY_STAGE = [
        1 => 'Đã Cân',
        3 => 'Đã Pha chế',
        4 => 'Đã THT',
        5 => 'Đã định hình',
        6 => 'Đã Bao phim',
        Stage::PRIMARY_PACKAGING => self::PRIMARY_PACKED,
        Stage::SECONDARY_PACKAGING => self::PACKED,
    ];

    /**
     * Biểu thức SQL "CASE ... END" (chưa có AS).
     *
     * @param string      $finished    cột finished của dòng stage_plan nối ở công đoạn cao nhất đã xong
     * @param string      $maxDone     công đoạn cao nhất đã xong
     * @param string      $maxPossible công đoạn cuối của lô
     * @param string|null $cancel      cột plan_master.cancel (bỏ qua nếu truy vấn đã lọc lô hủy)
     */
    public static function sqlCase(string $finished, string $maxDone, string $maxPossible, ?string $cancel = null): string
    {
        $primary = Stage::PRIMARY_PACKAGING;
        $secondary = Stage::SECONDARY_PACKAGING;

        $sql = 'CASE ';
        if ($cancel) {
            $sql .= "WHEN {$cancel} = 1 THEN '" . self::CANCELLED . "' ";
        }
        $sql .= "WHEN {$finished} = 1 AND ({$maxDone} = {$secondary} OR ({$maxDone} >= {$primary} AND {$maxDone} = {$maxPossible})) THEN '" . self::PACKED . "' ";
        $sql .= "WHEN {$finished} = 1 AND {$maxDone} = {$maxPossible} THEN '" . self::INTERMEDIATE_DONE . "' ";
        foreach ([$primary, 6, 5, 4, 3, 1] as $stage) {
            $sql .= "WHEN {$finished} = 1 AND {$maxDone} = {$stage} THEN '" . self::BY_STAGE[$stage] . "' ";
        }

        return $sql . "ELSE '" . self::NOT_STARTED . "' END";
    }

    /** Điều kiện SQL: lô đã hoàn tất (Đã ĐGTC hoặc Hoàn Tất BTP), không xét hủy */
    public static function sqlClosed(string $finished, string $maxDone, string $maxPossible): string
    {
        return "(IFNULL({$finished}, 0) = 1 AND (IFNULL({$maxDone}, 0) = " . Stage::SECONDARY_PACKAGING
            . " OR IFNULL({$maxDone}, 0) = IFNULL({$maxPossible}, -1)))";
    }
}
