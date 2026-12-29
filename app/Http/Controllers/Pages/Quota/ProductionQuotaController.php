<?php

namespace App\Http\Controllers\Pages\Quota;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Pages\Schedual\SchedualController;
use App\Services\SecondaryPackagingQuotaService;
use App\Support\Stage;
use App\Support\WeighSplit;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;


class ProductionQuotaController extends Controller
{
        public function index(Request $request)
        {

                $stage_code = $request->stage_code ?? 1;
                $production = session('user')['production_code'];

                $stage_code_room = $stage_code;
                if ($stage_code == 2) {
                        $stage_code_room = 1;
                } elseif (Stage::isPrintPackaging($stage_code)) {
                        $stage_code_room = Stage::PRIMARY_PACKAGING; // phòng in BB là phòng ĐGSC
                }


                // PC / THT: thêm phòng của công đoạn kia (WeighSplit::SHARED_ROOM_STAGES, user 11/12/2026 – THT2 cán ép ở phòng
                // PC S1); modal chỉ mở các phòng này cho dòng của BTP tách nhiều lần (data-cross, xem create.blade.php)
                $room = DB::table('room')
                        ->where('deparment_code', $production)
                        // In Bao Bì (11): chỉ phòng gắn cờ "Phòng in BB" (Dữ Liệu Gốc › Phòng Sản Xuất)
                        ->when(Stage::isPrintPackaging($stage_code), fn($q) => $q->where('print_packaging', 1))
                        ->when($stage_code == 2 && $production == 'PXTN', function ($q) {
                                return $q->where('code', 'LT2');
                        }, function ($q) use ($stage_code_room) {
                                return $q->whereIn('stage_code', WeighSplit::roomStages($stage_code_room));
                        })
                        ->where('active', true)
                        ->orderByRaw('stage_code = ? DESC', [$stage_code_room])
                        ->orderBy('code')
                        ->get();

                [$datas, $onlineCount, $onlineRoomsByProduct] = $this->quotaRows((int) $stage_code, $production, $request->boolean('show_online'));


                $historyCounts = DB::table('quota_history')
                        ->select('quota_id', DB::raw('count(*) as total'))
                        ->groupBy('quota_id')
                        ->get()
                        ->keyBy('quota_id');

                session()->put(['title' => "ĐỊNH MỨC THỜI GIAN SẢN XUẤT"]);
                //dd ($datas);
                return view('pages.quota.production.list', [
                        'datas' => $datas,
                        'stage_code' => $stage_code,
                        'room' => $room,
                        'historyCounts' => $historyCounts,
                        'onlineCount' => $onlineCount,
                        'showOnline' => $request->boolean('show_online'),
                        'onlineRoomsByProduct' => $onlineRoomsByProduct,
                ]);
        }

        /**
         * Danh sách định mức của 1 công đoạn đúng như lưới trang Định mức (dùng chung cho index() và export()).
         *
         * @return array{0: \Illuminate\Support\Collection, 1: int, 2: array}
         */
        private function quotaRows(int $stage_code, string $production, bool $showOnline): array
        {
                // map stage -> column boolean trong intermediate_category
                if ($stage_code <= 6) {

                        if ($stage_code == 1) {
                                $stage_name = "weight_1";
                        } elseif ($stage_code == 2) {
                                $stage_name = "weight_2";
                        } elseif ($stage_code == 3) {
                                $stage_name = "prepering";
                        } elseif ($stage_code == 4) {
                                $stage_name = "blending";
                        } elseif ($stage_code == 5) {
                                $stage_name = "forming";
                        } elseif ($stage_code == 6) {
                                $stage_name = "coating";
                        }

                        $category = "intermediate_category";
                        $joinField = "intermediate_code";
                        // Công đoạn tách nhiều lần (08/12/2026: Cân NL, PC, THT): mỗi lần 1 dòng, định mức riêng
                        $isSplit = WeighSplit::isSplitStage($stage_code);
                        $namesCol = $isSplit ? WeighSplit::STAGES[$stage_code]['names'] : null;


                        $datas = DB::table($category)
                                ->select(
                                        "{$category}.{$joinField} as intermediate_code",
                                        "{$category}.product_name_id",
                                        "{$category}.batch_size",
                                        "{$category}.unit_batch_size",
                                        "{$category}.batch_qty",
                                        "{$category}.unit_batch_qty",
                                        DB::raw("'NA' as finished_product_code"),
                                        DB::raw($isSplit ? 'wi.n as weigh_index' : '1 as weigh_index'),
                                        DB::raw($isSplit ? "{$category}.{$namesCol} as split_names" : 'NULL as split_names'),
                                        'product_name.name as product_name',
                                        'room.name as room_name',
                                        'room.code as room_code',
                                        'quota.room_id',
                                        'quota.p_time',
                                        'quota.m_time',
                                        'quota.C1_time',
                                        'quota.C2_time',
                                        'quota.maxofbatch_campaign',
                                        'quota.campaign_index',
                                        'quota.note',
                                        'quota.prepared_by',
                                        DB::raw("DATE_FORMAT(quota.created_at, '%d/%m/%Y') as created_at"),
                                        'quota.id',
                                        'quota.active',
                                        'quota.tank'
                                )
                                ->where("{$category}.{$stage_name}", '>', 0)
                                ->where("{$category}.active", true)
                                ->where("{$category}.deparment_code", $production)
                                // Lọc chỉ lấy 1 dòng duy nhất cho mỗi mã sản phẩm để tránh nhân dòng khi bảng danh mục bị trùng
                                ->whereIn("{$category}.id", function ($q) use ($category, $joinField, $production, $stage_name) {
                                        $q->select(DB::raw("MIN(id)"))
                                                ->from($category)
                                                ->where('active', true)
                                                ->where('deparment_code', $production)
                                                ->where($stage_name, '>', 0)
                                                ->groupBy($joinField);
                                })
                                // Công đoạn tách: nhân dòng BTP theo số lần (ô tỷ lệ = "2" hoặc "1:1")
                                ->when($isSplit, function ($q) use ($category, $stage_name) {
                                        $q->join(DB::raw('(SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) as wi'), function ($join) use ($category, $stage_name) {
                                                $col = "{$category}.{$stage_name}";
                                                $join->whereRaw("wi.n <= GREATEST(1, CASE WHEN {$col} LIKE '%:%'
                                                        THEN LENGTH({$col}) - LENGTH(REPLACE({$col}, ':', '')) + 1
                                                        ELSE CAST({$col} AS UNSIGNED) END)");
                                        });
                                })
                                // join product_name (sử dụng product_name.id = category.product_name_id)
                                ->leftJoin('product_name', 'product_name.id', '=', "{$category}.product_name_id")
                                // join quota: đảm bảo đồng thời stage_code và deparment_code trên quota khớp
                                ->leftJoin('quota', function ($join) use ($stage_code, $joinField, $production, $category, $isSplit) {
                                        $join->on("{$category}.{$joinField}", '=', "quota.{$joinField}")
                                                ->where('quota.stage_code', '=', $stage_code)
                                                ->where('quota.deparment_code', '=', $production);
                                        if ($isSplit) {
                                                $join->on('quota.weigh_index', '=', 'wi.n');
                                        }
                                })
                                ->leftJoin('room', 'quota.room_id', '=', 'room.id')
                                ->orderBy('quota.id', 'desc')
                                ->get();
                } elseif (Stage::isByProduct($stage_code)) {
                        // Theo mã TP: ĐGSC (7) chỉ mã tick ĐGSC, ĐGTC (10) chỉ mã tick ĐGTC, In Bao Bì (11) chỉ mã tick In Bao Bì
                        $packFlag = match ((int) $stage_code) {
                                Stage::SECONDARY_PACKAGING => 'secondary_parkaging',
                                Stage::PRINT_PACKAGING => 'print_packaging',
                                default => 'primary_parkaging',
                        };
                        $category = "finished_product_category";
                        $joinField = "finished_product_code";

                        $query = DB::table($category)
                                ->select(
                                        "{$category}.{$joinField} as finished_product_code",
                                        "{$category}.product_name_id",
                                        "{$category}.batch_qty",
                                        "{$category}.unit_batch_qty",
                                        "{$category}.intermediate_code",
                                        'product_name.name as product_name',
                                        'room.name as room_name',
                                        'room.code as room_code',
                                        'quota.room_id',
                                        'quota.p_time',
                                        'quota.m_time',
                                        'quota.C1_time',
                                        'quota.C2_time',
                                        'quota.maxofbatch_campaign',
                                        'quota.campaign_index',
                                        'quota.note',
                                        'quota.prepared_by',
                                        DB::raw("DATE_FORMAT(quota.created_at, '%d/%m/%Y') as created_at"),
                                        'quota.id',
                                        'quota.active',
                                        'quota.keep_dry'
                                )
                                ->leftJoin('product_name', 'product_name.id', '=', "{$category}.product_name_id")
                                ->leftJoin('quota', function ($join) use ($stage_code, $production, $category, $joinField) {
                                        $join->on("{$category}.{$joinField}", '=', "quota.{$joinField}")
                                                ->on("{$category}.intermediate_code", '=', "quota.intermediate_code")
                                                ->where('quota.stage_code', '=', $stage_code)
                                                ->where('quota.deparment_code', '=', $production);
                                })
                                ->leftJoin('room', 'quota.room_id', '=', 'room.id')
                                ->where("{$category}.active", true)
                                ->where("{$category}.deparment_code", $production)
                                ->where("{$category}.{$packFlag}", 1)
                                // Lọc chỉ lấy 1 dòng duy nhất cho mỗi mã sản phẩm để tránh nhân dòng khi bảng danh mục bị trùng
                                ->whereIn("{$category}.id", function ($q) use ($category, $joinField, $production) {
                                        $q->select(DB::raw("MIN(id)"))
                                                ->from($category)
                                                ->where('active', true)
                                                ->where('deparment_code', $production)
                                                ->groupBy($joinField, 'intermediate_code');
                                })
                                ->orderBy('quota.id', 'desc');

                        $datas = $query->get();

                        // ĐGTC theo ĐGSC Online (user 15/12/2026): khoá dòng, mặc định ẩn (ô tick show_online để hiện)
                        if ((int) $stage_code === Stage::SECONDARY_PACKAGING) {
                                $onlineMap = app(SecondaryPackagingQuotaService::class)->onlineFedMap($production);
                                foreach ($datas as $d) {
                                        $d->online_from = $d->id
                                                ? ($onlineMap[$d->intermediate_code . '|' . $d->finished_product_code . '|' . $d->room_id] ?? null)
                                                : null;
                                }
                                // Khu theo Online của từng sản phẩm → modal Thêm khoá các khu này
                                foreach ($onlineMap as $key => $sources) {
                                        [$ic, $fc, $rid] = explode('|', $key);
                                        $onlineRoomsByProduct[$ic . '|' . $fc][$rid] = $sources;
                                }
                                $onlineCount = $datas->whereNotNull('online_from')->count();
                                if (! $showOnline) {
                                        $datas = $datas->whereNull('online_from')->values();
                                }
                        }
                } else {
                        $datas = collect(); // an toàn nếu stage_code ngoài dự kiến
                }

                $onlineCount = $onlineCount ?? 0;
                $onlineRoomsByProduct = $onlineRoomsByProduct ?? [];

                return [$datas, $onlineCount, $onlineRoomsByProduct];
        }

        /** Các công đoạn của trang Định mức, theo thứ tự ô chọn công đoạn */
        private const EXPORT_STAGES = [1, 2, 3, 4, 5, 6, Stage::PRINT_PACKAGING, Stage::PRIMARY_PACKAGING, Stage::SECONDARY_PACKAGING];

        private function stageLabel(int $stage_code, string $production): string
        {
                return match ($stage_code) {
                        1 => 'Cân NL',
                        2 => $production == 'PXTN' ? 'Xử lý Bao Bì' : 'Cân NL Khác',
                        3 => 'Pha Chế',
                        4 => 'Trộn Hoàn Tất',
                        5 => 'Định Hình',
                        6 => 'Bao Phim',
                        Stage::PRINT_PACKAGING => 'In Bao Bì',
                        Stage::PRIMARY_PACKAGING => 'Đóng Gói Sơ Cấp (ĐGSC)',
                        Stage::SECONDARY_PACKAGING => 'Đóng Gói Thứ Cấp (ĐGTC)',
                        default => 'Công đoạn ' . $stage_code,
                };
        }

        /**
         * Xuất Excel định mức (user 15/12/2026).
         * scope=stage (mặc định): công đoạn đang xem, đúng như lưới (kể cả ô "Hiện cả định mức theo ĐGSC Online").
         * scope=all: mọi công đoạn của phân xưởng, mỗi công đoạn 1 sheet (ĐGTC lấy cả dòng theo ĐGSC Online).
         */
        public function export(Request $request)
        {
                $production = session('user')['production_code'];
                $all = $request->input('scope') === 'all';
                $stageCode = (int) ($request->stage_code ?? 1);
                if (! in_array($stageCode, self::EXPORT_STAGES, true)) {
                        $stageCode = 1;
                }

                $spreadsheet = new Spreadsheet();
                $spreadsheet->removeSheetByIndex(0);
                foreach ($all ? self::EXPORT_STAGES : [$stageCode] as $stage) {
                        [$rows] = $this->quotaRows($stage, $production, $all || $request->boolean('show_online'));
                        $this->fillExportSheet($spreadsheet->createSheet(), $stage, $production, $rows);
                }
                $spreadsheet->setActiveSheetIndex(0);

                $fileName = 'Dinh_Muc_San_Xuat_' . $production . '_'
                        . ($all ? 'Tat_Ca_Cong_Doan' : trim(preg_replace('/[^A-Za-z0-9]+/', '_', Str::ascii($this->stageLabel($stageCode, $production))), '_'))
                        . '_' . now()->format('d-m-Y_His') . '.xlsx';

                return response()->streamDownload(function () use ($spreadsheet) {
                        // Dọn output buffer: một ký tự thừa ở đầu luồng là Excel báo file hỏng
                        while (ob_get_level()) {
                                ob_end_clean();
                        }
                        (new Xlsx($spreadsheet))->save('php://output');
                }, $fileName, [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ]);
        }

        /** Một sheet = một công đoạn, cột như lưới (bỏ các cột nút bấm) */
        private function fillExportSheet(Worksheet $sheet, int $stage_code, string $production, $rows): void
        {
                $label = $this->stageLabel($stage_code, $production);
                $sheet->setTitle(mb_substr(str_replace(['/', '\\', '?', '*', '[', ']', ':'], ' ', $label), 0, 31));

                $isSplit = WeighSplit::isSplitStage($stage_code);
                $isPack = Stage::isPackaging($stage_code);

                // [tiêu đề, độ rộng, hàm lấy giá trị]
                $cols = [['STT', 6, fn($d, $i) => $i]];
                $cols[] = ['Mã BTP', 16, fn($d) => $d->intermediate_code];
                if (Stage::isByProduct($stage_code)) {
                        $cols[] = ['Mã TP', 16, fn($d) => $d->finished_product_code];
                }
                $cols[] = ['Tên Sản Phẩm', 36, fn($d) => $d->product_name];
                if ($isSplit) {
                        $cols[] = ['Lần', 24, fn($d) => $d->split_names
                                ? 'Lần ' . $d->weigh_index . ': ' . WeighSplit::name($d->split_names, (int) $d->weigh_index, $stage_code)
                                : ''];
                }
                $cols[] = ['Cỡ Lô', 12, fn($d) => is_numeric($d->batch_qty) ? $d->batch_qty + 0 : $d->batch_qty];
                $cols[] = ['ĐVT', 8, fn($d) => $d->unit_batch_qty];
                if ($stage_code == 3 || $stage_code == 4) {
                        $cols[] = ['Bồn LP', 9, fn($d) => $d->id ? ($d->tank ? 'Có' : 'Không') : ''];
                }
                if ($isPack) {
                        $cols[] = ['Khử Ẩm EV', 11, fn($d) => $d->id ? ($d->keep_dry ? 'Có' : 'Không') : ''];
                }
                $cols[] = ['Phòng Sản Xuất', 26, fn($d) => $d->room_name];
                $cols[] = ['Mã Phòng', 11, fn($d) => $d->room_code];
                $cols[] = ['Chuẩn Bị', 10, fn($d) => $d->p_time];
                $cols[] = ['Sản Xuất', 10, fn($d) => $d->m_time];
                $cols[] = ['Vệ Sinh Cấp I', 10, fn($d) => $d->C1_time];
                $cols[] = ['Vệ Sinh Cấp II', 10, fn($d) => $d->C2_time];
                $cols[] = ['Số Lô Chiến Dịch', 11, fn($d) => is_numeric($d->maxofbatch_campaign) ? $d->maxofbatch_campaign + 0 : $d->maxofbatch_campaign];
                if ($stage_code <= 2) {
                        $cols[] = ['Hệ Số CD', 9, fn($d) => is_numeric($d->campaign_index) ? $d->campaign_index + 0 : $d->campaign_index];
                }
                $cols[] = ['Ghi Chú', 24, fn($d) => $d->note];
                $cols[] = ['Người Tạo', 22, fn($d) => $d->prepared_by];
                $cols[] = ['Ngày Tạo', 12, fn($d) => $d->created_at];
                $cols[] = ['Trạng Thái', 15, fn($d) => ! $d->id || ! $d->room_name ? 'Thiếu định mức' : ($d->active ? 'Đang dùng' : 'Vô hiệu')];
                if ($stage_code == Stage::SECONDARY_PACKAGING) {
                        $cols[] = ['Theo ĐGSC Online', 16, fn($d) => $d->online_from ?? ''];
                }

                $lastCol = Coordinate::stringFromColumnIndex(count($cols));
                $sheet->setCellValue('A1', 'ĐỊNH MỨC THỜI GIAN SẢN XUẤT – ' . mb_strtoupper($label));
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->setCellValue('A2', 'Phân xưởng: ' . $production . '   ·   Xuất lúc: ' . now()->format('d/m/Y H:i')
                        . '   ·   Người xuất: ' . (session('user')['fullName'] ?? '') . '   ·   Số dòng: ' . count($rows));
                $sheet->mergeCells("A2:{$lastCol}2");

                $headerRow = 4;
                $timeCols = [];
                foreach ($cols as $i => [$title, $width]) {
                        $letter = Coordinate::stringFromColumnIndex($i + 1);
                        $sheet->setCellValue($letter . $headerRow, $title);
                        $sheet->getColumnDimension($letter)->setWidth($width);
                        if (in_array($title, ['Chuẩn Bị', 'Sản Xuất', 'Vệ Sinh Cấp I', 'Vệ Sinh Cấp II'], true)) {
                                $timeCols[] = $i;
                        }
                }
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
                        'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_CENTER,
                                'vertical' => Alignment::VERTICAL_CENTER,
                                'wrapText' => true,
                        ],
                ]);

                $r = $headerRow;
                foreach (array_values(is_array($rows) ? $rows : $rows->all()) as $idx => $d) {
                        $r++;
                        foreach ($cols as $i => [, , $get]) {
                                $value = $get($d, $idx + 1);
                                $cell = Coordinate::stringFromColumnIndex($i + 1) . $r;
                                // Thời gian HH:mm ghi dạng chữ: có định mức > 24 giờ, Excel đổi sang giờ sẽ sai
                                if (in_array($i, $timeCols, true) || ! is_int($value) && ! is_float($value)) {
                                        $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), DataType::TYPE_STRING);
                                } else {
                                        $sheet->setCellValue($cell, $value);
                                }
                        }
                        if (! $d->id || ! $d->room_name) {
                                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FCE4D6');
                        } elseif (! $d->active) {
                                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFont()->getColor()->setRGB('C00000');
                        } elseif (! empty($d->online_from)) {
                                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF3F8');
                        }
                }

                $sheet->getStyle("A{$headerRow}:{$lastCol}{$r}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("A" . ($headerRow + 1) . ":{$lastCol}{$r}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$r}");
                $sheet->freezePane('A' . ($headerRow + 1));
        }


        public function check_code_room_id(Request $request)
        {


                $room_id = $request->room_id;
                $intermediate_code = $request->intermediate_code;
                $finished_product_code = $request->finished_product_code;

                $process_code = $intermediate_code . "_" . $finished_product_code . "_" . $room_id;

                if ($request->stage_code == 2) {
                        $process_code = $process_code . "_" . $request->stage_code;
                }
                $process_code .= Stage::printQuotaSuffix($request->stage_code); // In Bao Bì: "..._11"

                // Cân NL lần ≥ 2 có mã định mức riêng "<BTP>_NA_<phòng>_L<lần>"; phòng của công đoạn khác thêm "_S<CĐ>"
                $process_code .= WeighSplit::quotaSuffix(WeighSplit::quotaIndex($request->stage_code, $request->weigh_index));
                $process_code .= WeighSplit::crossRoomSuffix($request->stage_code, DB::table('room')->where('id', $room_id)->value('stage_code'));

                $exists = DB::table('quota')
                        ->where('process_code', $process_code) // bỏ khoảng trắng
                        ->exists();

                return response()->json([
                        'exists' => $exists,
                ]);
        }

        public function store(Request $request)
        {

                $selectedRooms = $request->input('room_id');

                $validator = Validator::make($request->all(), [
                        'intermediate_code' => 'required|string',
                        'room_id'   => 'required|array',
                        'room_id.*' => 'integer|exists:room,id',
                        'p_time' => ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'm_time' => ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'C1_time' => ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'C2_time' =>  ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'maxofbatch_campaign' => 'required',
                ], [
                        'intermediate_code.required' => 'Vui lòng chọn sản phẩm.',
                        'room_id.required' => 'Vui lòng chọn phòng sản xuất',
                        'p_time.required' => 'Vui lòng nhập thời gian chuẩn bị',
                        'p_time.regex' => 'Thời gian chuẩn bị phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'm_time.required' => 'Vui lòng nhập thời gian sản xuất',
                        'm_time.regex' => 'Thời gian sản xuất phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'C1_time.required' => 'Vui lòng nhập thời gian vệ sinh cấp I',
                        'C1_time.regex' => 'Thời gian vệ sinh cấp I phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'C2_time.required' => 'Vui lòng nhập thời gian vệ sinh cấp II',
                        'C2_time.regex' => 'Thời gian vệ sinh cấp II phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'maxofbatch_campaign.required' => 'Vui lòng nhập số lô tối đa',
                ]);

                if ($validator->fails()) {
                        if ($request->expectsJson() || $request->ajax()) {
                                $errorBag = $request->stage_code <= 6 ? 'create_inter_Errors' : 'create_finished_Errors';
                                return response()->json([
                                        'errors' => [
                                                $errorBag => $validator->errors()
                                        ]
                                ], 422);
                        }

                        if ($request->stage_code <= 6) {
                                return redirect()->back()->withErrors($validator, 'create_inter_Errors')->withInput();
                        }
                        return redirect()->back()->withErrors($validator, 'create_finished_Errors')->withInput();
                }

                // ĐGTC: khu nhận định mức theo ĐGSC Online thì không thêm tay (thêm / sửa ở ĐGSC) – user 15/12/2026
                if ((int) $request->stage_code === Stage::SECONDARY_PACKAGING) {
                        $onlineMap = app(SecondaryPackagingQuotaService::class)
                                ->onlineFedMap(null, (string) $request->intermediate_code, (string) $request->finished_product_code);
                        $blocked = [];
                        foreach ($selectedRooms as $rid) {
                                $src = $onlineMap[$request->intermediate_code . '|' . $request->finished_product_code . '|' . $rid] ?? null;
                                if ($src) {
                                        $blocked[] = DB::table('room')->where('id', $rid)->value('code') . ' (theo ' . $src . ')';
                                }
                        }
                        if ($blocked) {
                                $msg = 'Khu ' . implode(', ', $blocked) . ' nhận định mức theo ĐGSC Online – thêm / sửa định mức ở công đoạn ĐGSC.';
                                if ($request->expectsJson() || $request->ajax()) {
                                        return response()->json(['errors' => ['create_finished_Errors' => ['room_id' => [$msg]]], 'message' => $msg], 422);
                                }
                                return redirect()->back()->with('error', $msg)->withInput();
                        }
                }

                if ($request->stage_code <= 6) {
                        $process_code = $request->intermediate_code . "_NA";
                        $finished_product_code = "NA";
                } else {
                        $process_code = $request->intermediate_code . "_" . $request->finished_product_code;
                        $finished_product_code = $request->finished_product_code;
                }

                $process_code_index = NULL;
                if ($request->stage_code == 2) {
                        $process_code_index = "_2";
                }
                $process_code_index .= Stage::printQuotaSuffix($request->stage_code); // In Bao Bì: "..._11"

                // In Bao Bì chỉ khai được ở phòng gắn cờ "Phòng in BB" của phân xưởng (user 28/12/2026)
                if (Stage::isPrintPackaging($request->stage_code)) {
                        $printRooms = DB::table('room')->whereIn('id', $selectedRooms)->where('active', 1)
                                ->where('deparment_code', session('user')['production_code'])
                                ->where('stage_code', Stage::PRIMARY_PACKAGING)->where('print_packaging', 1)->count();
                        if ($printRooms !== count(array_unique($selectedRooms))) {
                                $msg = 'Chỉ khai được định mức In Bao Bì cho phòng gắn cờ "Phòng in BB" (Dữ Liệu Gốc › Phòng Sản Xuất).';
                                if ($request->expectsJson() || $request->ajax()) {
                                        return response()->json(['errors' => ['create_finished_Errors' => ['room_id' => [$msg]]], 'message' => $msg], 422);
                                }
                                return redirect()->back()->with('error', $msg)->withInput();
                        }
                }

                // Phòng của công đoạn khác (PC ⇄ THT) chỉ dành cho lần tách của BTP khai nhiều lần (user 11/12/2026)
                $roomStages = DB::table('room')->whereIn('id', $selectedRooms)->pluck('stage_code', 'id');
                $crossRooms = $roomStages->filter(fn($rs) => (int) $rs !== (int) $request->stage_code && (int) $request->stage_code !== 2
                        && ! Stage::isPrintPackaging($request->stage_code)); // phòng in BB giữ công đoạn ĐGSC
                if ($crossRooms->isNotEmpty()) {
                        $splitCol = WeighSplit::STAGES[(int) $request->stage_code]['ratio'] ?? null;
                        $parts = $splitCol ? WeighSplit::count(DB::table('intermediate_category')
                                ->where('intermediate_code', $request->intermediate_code)->where('active', 1)->value($splitCol)) : 0;
                        $allowed = $crossRooms->every(fn($rs) => in_array((int) $rs, WeighSplit::roomStages($request->stage_code), true));
                        if ($parts < 2 || ! $allowed) {
                                $msg = 'Phòng của công đoạn khác chỉ chọn được cho các lần tách (BTP khai PC / THT nhiều lần).';
                                $errorBag = $request->stage_code <= 6 ? 'create_inter_Errors' : 'create_finished_Errors';
                                if ($request->expectsJson() || $request->ajax()) {
                                        return response()->json(['errors' => [$errorBag => ['room_id' => [$msg]]]], 422);
                                }
                                return redirect()->back()->withErrors(['room_id' => $msg], $errorBag)->withInput();
                        }
                }

                // Cân NL nhiều lần: định mức của lần cân thứ mấy (lần ≥ 2 thêm hậu tố _L<lần>)
                $weigh_index = WeighSplit::quotaIndex($request->stage_code, $request->weigh_index);
                $process_code_index .= WeighSplit::quotaSuffix($weigh_index);

                $dataToInsert = [];
                foreach ($selectedRooms as $selectedRoom) {
                        $dataToInsert[] = [
                                'process_code' => $process_code . "_" . $selectedRoom . $process_code_index
                                        . WeighSplit::crossRoomSuffix($request->stage_code, $roomStages[$selectedRoom] ?? null),
                                'intermediate_code' => $request->intermediate_code,
                                'finished_product_code' => $finished_product_code,
                                'room_id' => $selectedRoom,
                                'p_time' => $request->p_time,
                                'm_time' => $request->m_time,
                                'C1_time' => $request->C1_time,
                                'C2_time' => $request->C2_time,
                                'stage_code' => $request->stage_code,
                                'weigh_index' => $weigh_index,
                                'maxofbatch_campaign' => $request->maxofbatch_campaign,
                                'campaign_index' => $request->campaign_index ?? 1,
                                'note' => $request->note ?? "NA",
                                'deparment_code' =>  session('user')['production_code'],
                                'prepared_by' => session('user')['fullName'],
                                'created_at' => now(),
                        ];
                }

                DB::table('quota')->insert($dataToInsert);

                // Định mức ĐGSC mới → định mức ĐGTC ở các khu liên kết (room_links): CHỈ phòng ĐGSC Online
                // (tạo mới hoặc cập nhật theo); phòng Offline không ảnh hưởng ĐGTC (user 15/12/2026)
                $sync = [];
                if ((int) $request->stage_code === Stage::PRIMARY_PACKAGING) {
                        $newIds = DB::table('quota')->whereIn('process_code', array_column($dataToInsert, 'process_code'))->pluck('id')->all();
                        $sync = app(SecondaryPackagingQuotaService::class)->syncOnlineFromPrimary($newIds, session('user')['fullName']);
                }
                if (!isset($request->quotaView)) {
                        $SchedualController = new SchedualController();
                        return response()->json([
                                'plan' => $SchedualController->getPlanWaiting(session('user')['production_code'])
                        ]);
                }


                return redirect()->back()->with('success', 'Đã thêm thành công!' . $this->secondarySyncMessage($sync));
        }

        public function update(Request $request)
        {
                //dd ($request->all());
                $validator = Validator::make($request->all(), [
                        'p_time' => ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'm_time' => ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'C1_time' => ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'C2_time' =>  ['required', 'string', 'regex:/^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$/'],
                        'maxofbatch_campaign' => 'required',
                ], [
                        'p_time.required' => 'Vui lòng nhập thời gian chuẩn bị',
                        'p_time.regex' => 'Thời gian chuẩn bị phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'm_time.required' => 'Vui lòng nhập thời gian sản xuất',
                        'm_time.regex' => 'Thời gian sản xuất phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'C1_time.required' => 'Vui lòng nhập thời gian vệ sinh cấp I',
                        'C1_time.regex' => 'Thời gian vệ sinh cấp I phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'C2_time.required' => 'Vui lòng nhập thời gian vệ sinh cấp II',
                        'C2_time.regex' => 'Thời gian vệ sinh cấp II phải đúng định dạng HH:mm (phút là 00, 15, 30 hoặc 45)',
                        'maxofbatch_campaign.required' => 'Vui lòng nhập số lô tối đa',
                ]);

                if ($validator->fails()) {
                        if ($request->expectsJson() || $request->ajax()) {
                                return response()->json([
                                        'errors' => [
                                                'updateErrors' => $validator->errors()
                                        ]
                                ], 422);
                        }
                        return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
                }

                if ($src = app(SecondaryPackagingQuotaService::class)->onlineSourceOf($request->id)) {
                        return redirect()->back()->with('error', $this->onlineLockedMessage($src));
                }

                $this->logQuotaHistory($request->id);

                DB::table('quota')->where('id', $request->id)->update([

                        'p_time' => $request->p_time,
                        'm_time' => $request->m_time,
                        'C1_time' => $request->C1_time,
                        'C2_time' => $request->C2_time,
                        'maxofbatch_campaign' => $request->maxofbatch_campaign,
                        'note' => $request->note,
                        'prepared_by' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);

                // ĐGSC ở phòng Online → định mức ĐGTC ở khu liên kết đi theo
                $sync = app(SecondaryPackagingQuotaService::class)
                        ->syncOnlineFromPrimary([(int) $request->id], session('user')['fullName']);
                $message = 'Cập nhật thành công!' . $this->secondarySyncMessage($sync);

                return redirect()->back()->with('success', $message);
        }

        public function deActive(Request $request)
        {

                $quota = DB::table('quota')->where('id', $request->id)->first();

                if (!$quota) {
                        return response()->json(['success' => false, 'message' => 'Không tìm thấy định mức']);
                }

                if (Stage::isByProduct($quota->stage_code)) {
                        $quota_count = DB::table('quota')->where('finished_product_code', $quota->finished_product_code)->where('stage_code', $quota->stage_code)->where('active', 1)->count();
                } else {
                        $quota_count = DB::table('quota')->where('intermediate_code', $quota->intermediate_code)->where('stage_code', $quota->stage_code)->where('weigh_index', $quota->weigh_index ?? 1)->where('active', 1)->count();
                }

                if ($src = app(SecondaryPackagingQuotaService::class)->onlineSourceOf($quota->id)) {
                        return response()->json(['success' => false, 'message' => $this->onlineLockedMessage($src)]);
                }

                $currentActive = (int) $quota->active;
                $newActive = $currentActive ? 0 : 1;

                // Nếu đang muốn vô hiệu hóa mà chỉ còn 1 định mức active → chặn
                if ($newActive === 0 && $quota_count <= 1) {
                        return response()->json([
                                'success' => false,
                                'message' => 'Hiện tại chỉ còn một định mức cho sản phẩm này, không được vô hiệu hóa!'
                        ]);
                }

                $this->logQuotaHistory($request->id);

                DB::table('quota')->where('id', $request->id)->update([
                        'active' => $newActive,
                        'prepared_by' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);

                return response()->json([
                        'success' => true,
                        'active' => $newActive
                ]);
        }
        public function tank_keepDry(Request $request)
        {
                if ($src = app(SecondaryPackagingQuotaService::class)->onlineSourceOf($request->id)) {
                        return response()->json(['success' => false, 'message' => $this->onlineLockedMessage($src)], 403);
                }

                $this->logQuotaHistory($request->id);

                DB::table('quota')
                        ->where('id', $request->id)
                        ->when($request->stage_code == 3 || $request->stage_code == 4, function ($query) use ($request) {
                                $query->update(['tank' => $request->checked == "false" ? 0 : 1]);
                        })
                        // Khử ẩm EV: cột hiện ở trang Đóng gói (ĐGSC, ĐGTC); giữ nhánh 5 cũ
                        ->when($request->stage_code == 5 || Stage::isPackaging($request->stage_code), function ($query) use ($request) {
                                $query->update(['keep_dry' => $request->checked == "false" ? 0 : 1]);
                        });

                $sync = app(SecondaryPackagingQuotaService::class)
                        ->syncOnlineFromPrimary([(int) $request->id], session('user')['fullName'], ['keep_dry']);

                return response()->json(['success' => true, 'secondary' => $sync]);
        }

        public function updateTime(Request $request)
        {
                if ($src = app(SecondaryPackagingQuotaService::class)->onlineSourceOf($request->id)) {
                        return response()->json(['success' => false, 'message' => $this->onlineLockedMessage($src)], 403);
                }

                $this->logQuotaHistory($request->id);

                DB::table('quota')
                        ->where('id', $request->id)
                        ->update([
                                $request->name => $request->time,
                                'prepared_by' => session('user')['fullName'],
                                'updated_at' => now(),
                        ]);

                // Sửa nhanh một ô của ĐGSC Online → chỉ ô đó được chép sang ĐGTC (ghi chú không chép)
                $sync = app(SecondaryPackagingQuotaService::class)
                        ->syncOnlineFromPrimary([(int) $request->id], session('user')['fullName'], [$request->name]);

                return response()->json(['success' => true, 'secondary' => $sync]);
        }

        public function history(Request $request)
        {
                $histories = DB::table('quota_history')
                        ->where('quota_id', $request->quota_id)
                        ->orderBy('id', 'desc')
                        ->get();

                $current = DB::table('quota')
                        ->where('id', $request->quota_id)
                        ->first();

                return response()->json([
                        'current' => $current,
                        'history' => $histories
                ]);
        }

        /** ĐGTC theo ĐGSC Online: không sửa / vô hiệu riêng */
        private function onlineLockedMessage(string $sources): string
        {
                return 'Định mức ĐGTC này theo ĐGSC Online (' . $sources . ') – sửa ở công đoạn ĐGSC, ĐGTC sẽ cập nhật theo.';
        }

        /** Phần thông báo thêm sau khi đồng bộ ĐGTC theo ĐGSC Online */
        private function secondarySyncMessage(array $sync): string
        {
                $parts = [];
                if ($sync['updated'] ?? 0) {
                        $parts[] = 'cập nhật ' . $sync['updated'];
                }
                if ($sync['created'] ?? 0) {
                        $parts[] = 'tạo mới ' . $sync['created'];
                }
                return $parts ? ' Đã ' . implode(', ', $parts) . ' định mức ĐGTC theo ĐGSC Online.' : '';
        }

        private function logQuotaHistory($quota_id)
        {
                $quota = DB::table('quota')->where('id', $quota_id)->first();
                if ($quota) {
                        app(SecondaryPackagingQuotaService::class)->logHistory($quota, session('user')['fullName'] ?? '');
                }
        }
}
