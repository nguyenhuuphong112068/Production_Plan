<?php

namespace App\Http\Controllers\Pages\MaterData;

use App\Http\Controllers\Controller;
use App\Services\RoomOccupancyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{

        public function index()
        {
                $datas = DB::table('room')->where('deparment_code', session('user')['production_code'])->orderBy('stage_code', 'asc')->orderBy('order_by', 'asc')->get();
                $stages = DB::table('stages')->get();
                $stage_groups = DB::table('stage_groups')->get();
                $blister_types = DB::table('blister_type')->where('active', true)->get();
                session()->put(['title' => 'DỮ LIỆU GỐC - PHÒNG SẢN XUẤT']);
                $historyCounts = DB::table('room_history')->select('room_id', DB::raw('count(*) as total'))->groupBy('room_id')->get()->keyBy('room_id');
        return view('pages.materData.room.list', [
                        'datas' => $datas,
                        'stages' => $stages,
                        'stage_groups' => $stage_groups,
                        'blister_types' => $blister_types
                , 'historyCounts' => $historyCounts]);
        }


        public function store(Request $request)
        {


                $validator = Validator::make($request->all(), [
                        'code' => 'required|unique:room,code',
                        'name' => 'required|unique:room,name',
                        'stage_code' => 'required',
                        'production_group' => 'required',
                        'main_equiment_name' => 'required',
                        'capacity' => 'required',
                ], [
                        'code.required' => 'Vui lòng nhập nhập mã phòng sản xuất',
                        'code.unique' => 'Mã sản phẩm đã tồn tại trong hệ thống',
                        'name.required' => 'Vui lòng nhập tên phòng sản xuất',
                        'name.unique' => 'Tên Phòng đã tồn tại trong hệ thống',
                        'stage_code.required' => 'Vui lòng chọn công đoạn',
                        'production_group.required' => 'Vui lòng nhập tổ quản lý',
                        'main_equiment_name.required' => 'Vui lòng nhập tên thiết bị chính ',
                        'capacity.required' => 'Vui lòng nhập công suất máy',

                ]);

                $this->checkMachineType($validator, $request->stage_code, $request->blister_type_code);
                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
                }

                $stage_code = DB::table('stages')->where('code', $request->stage_code)->pluck('name');
                $order_by =  DB::table('room')->where('stage_code', $request->stage_code)->count('name');

                DB::table('room')->insert([
                        'order_by' =>  $order_by ?? 0 + 1,
                        'code' => $request->code,
                        'name' => $request->name,
                        'stage' =>  $stage_code[0],
                        'capacity' => $request->capacity == 0 ? null : $request->capacity,
                        'main_equiment_name' => $request->main_equiment_name,
                        'stage_code' => $request->stage_code,
                        'group_code' => $request->stage_code,
                        'production_group' => $request->production_group,
                        'blister_type_code' => $this->machineTypeFor($request->stage_code, $request->blister_type_code),
                        'deparment_code' => session('user')['production_code'],
                        'active' => true,
                        'only_maintenance' => $request->stage_code == 8 ? 1 : 0,
                        'prepareBy' => session('user')['fullName'],
                        'created_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Đã thêm thành công!');
        }

        public function update(Request $request)
        {

                $validator = Validator::make($request->all(), [
                        //'name' => 'required',
                        'main_equiment_name' => 'required',
                        'capacity' => 'required',
                        //'stage_code' => 'required',
                        //'production_group' => 'required',
                ], [
                        //'code.required' => 'Vui lòng nhập mã phòng sản xuất',
                        //'code.unique' => 'Mã sản phẩm đã tồn tại trong hệ thống',
                        //'name.required' => 'Vui lòng nhập tên phòng sản xuất',
                        // 'name.required' => 'Tên Phòng đã tồn tại trong hệ thống',
                        // 'stage_code.required' => 'Vui lòng chọn công đoạn',
                        // 'production_group.required' => 'Vui lòng nhập tổ quản lý',
                        'main_equiment_name.required' => 'Vui lòng nhập tên thiết bị chính ',
                        'capacity.required' => 'Vui lòng nhập công suất máy',

                ]);

                $room = DB::table('room')->where('code', $request->code)->first();
                $this->checkMachineType($validator, $room->stage_code ?? null, $request->blister_type_code);
                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
                }

        if ($room) {$this->logHistory($room->id);}
        DB::table('room')->where('code', $request->code)->update([

                        'main_equiment_name' => $request->main_equiment_name,
                        'capacity' => $request->capacity,
                        'blister_type_code' => $this->machineTypeFor($room->stage_code, $request->blister_type_code),
                        // Phòng gói đầu: số lô sản xuất giữ phòng cùng lúc ở Thực Thi Sản Xuất (1, 2 hoặc không giới hạn)
                        'max_parallel' => $request->filled('max_parallel')
                                && array_key_exists((int) $request->max_parallel, RoomOccupancyService::PARALLEL_OPTIONS)
                                ? (int) $request->max_parallel : ($room->max_parallel ?? 1),

                        'prepareBy' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        public function deActive(Request $request)
        {
                $this->logHistory($request->id);
                DB::table('room')->where('id', $request->id)->update([
                        'active' => !$request->active,
                        'prepareBy' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Vô Hiệu Hóa thành công!');
        }

    /**
     * Loại máy (Dữ Liệu Gốc › Nhóm Máy) chỉ khai cho phòng Định Hình (5) và Đóng Gói (7).
     * Phòng ĐH có loại máy => được kiểm soát trùng khuôn Định Hình; phòng ĐG lọc khuôn ép vỉ theo loại máy.
     */
    protected function machineTypeFor($stageCode, $typeCode)
    {
        return in_array((int) $stageCode, [5, 7], true) && $typeCode !== null && $typeCode !== '' ? (int) $typeCode : null;
    }

    protected function checkMachineType($validator, $stageCode, $typeCode)
    {
        $validator->after(function ($v) use ($stageCode, $typeCode) {
            $code = $this->machineTypeFor($stageCode, $typeCode);
            if ($code === null) {
                return;
            }
            $ok = DB::table('blister_type')->where('code', $code)->where('stage_code', (int) $stageCode)->where('active', 1)->exists();
            if (! $ok) {
                $v->errors()->add('blister_type_code', 'Loại máy không thuộc công đoạn của phòng hoặc đã ngưng hoạt động.');
            }
        });
    }

    public function logHistory($id)
    {
        $current = DB::table('room')->where('id', $id)->first();
        if ($current) {
            $data = (array) $current;
            $data['room_id'] = $data['id'];
            unset($data['id']);
            // Chỉ chép cột room_history có: room thêm cột (vd require_mold 05/11/2026) mà bảng lịch sử
            // chưa có thì insert lỗi "Unknown column" và mọi lần sửa phòng đều hỏng.
            $columns = \Illuminate\Support\Facades\Schema::getColumnListing('room_history');
            DB::table('room_history')->insert(array_intersect_key($data, array_flip($columns)));
        }
    }

    public function history(Request $request)
    {
        $histories = DB::table('room_history')
            ->where('room_id', $request->id)
            ->orderBy('id', 'desc')
            ->get();
            
        $current = DB::table('room')->where('id', $request->id)->first();

        return response()->json([
            'current' => $current,
            'history' => $histories
        ]);
    }

}