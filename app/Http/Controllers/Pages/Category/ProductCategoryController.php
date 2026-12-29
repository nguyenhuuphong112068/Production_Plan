<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProductCategoryController extends Controller
{
        private function logHistory($id) {
            $cat = DB::table('finished_product_category')->where('id', $id)->first();
            if ($cat) {
                $data = (array) $cat;
                $data['category_id'] = $data['id'];
                unset($data['id']);
                DB::table('finished_product_category_history')->insert($data);
            }
        }

        public function history(Request $request) {
            $history = DB::table('finished_product_category_history')
                ->select(
                    'finished_product_category_history.*', 
                    'product_name.name as product_name',
                    'market.code as market_name',
                    'specification.name as specification_name'
                )
                ->leftJoin('product_name', 'finished_product_category_history.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category_history.market_id', 'market.id')
                ->leftJoin('specification', 'finished_product_category_history.specification_id', 'specification.id')
                ->where('finished_product_category_history.category_id', $request->category_id)
                ->orderBy('finished_product_category_history.id', 'desc')
                ->get();

            $current = DB::table('finished_product_category')
                ->select(
                    'finished_product_category.*', 
                    'product_name.name as product_name',
                    'market.code as market_name',
                    'specification.name as specification_name'
                )
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->leftJoin('specification', 'finished_product_category.specification_id', 'specification.id')
                ->where('finished_product_category.id', $request->category_id)
                ->first();

            return response()->json([
                'current' => $current,
                'history' => $history
            ]);
        }

        public function index(){

                $markets = DB::table('market')->where('active', true)->orderBy('code','asc')->get();
                $specifications = DB::table('specification')->orderBy('name','asc')->get();
                $productNames = DB::table('product_name')->where('active', true)->orderBy('name','asc')->get();
          
                $intermediate_category = DB::table('intermediate_category')
                ->select('intermediate_category.*',
                        'dosage.name as dosage_name' , 
                        'product_name.name as product_name')
                ->leftJoin('product_name','intermediate_category.product_name_id','product_name.id')
                ->leftJoin('dosage','intermediate_category.dosage_id','dosage.id')
                ->when(!user_has_permission(session('user')['userId'], 'view_Hypothesis_category', 'boolean'),
                        function ($q) { return $q->where('intermediate_category.IsHypothesis', 0);
                })
                ->when(!user_has_permission(session('user')['userId'], 'category_product_create', 'boolean'),
                        function ($q) { return $q->where('intermediate_category.IsHypothesis', 1);
                })
                ->where('intermediate_category.active', true)
                ->where('intermediate_category.cancel', 0)
                ->where('intermediate_category.deparment_code', session('user')['production_code'])
                ->orderBy('product_name.name','asc')->get();

                //dd ($intermediate_category);

                $datas = DB::table('finished_product_category')
                ->select('finished_product_category.*', 
                        'intermediate_category.intermediate_code',
                        'intermediate_category.batch_size',
                        'intermediate_category.unit_batch_size',
                        'market.code as market',
                        'specification.name as specification',
                        // Dược sĩ phụ trách của mã TP là dược sĩ phụ trách của mã BTP tương ứng,
                        // danh mục thành phẩm không tự xác định nữa
                        'pharmacist.fullName as pharmacist_name',
                        DB::raw('fp_name.name AS finished_product_name'),
                        DB::raw('im_name.name AS intermediate_product_name'),
                )
                ->where('finished_product_category.deparment_code', session('user')['production_code'])
                ->when(!user_has_permission(session('user')['userId'], 'view_Hypothesis_category', 'boolean'),
                        function ($q) {
                                return $q->where('finished_product_category.IsHypothesis', 0);
                        }
                )->where ('finished_product_category.cancel',0)
                ->leftJoin('intermediate_category','finished_product_category.intermediate_code','intermediate_category.intermediate_code')
                ->leftJoin('product_name as fp_name','finished_product_category.product_name_id','=','fp_name.id')
                ->leftJoin('product_name as im_name','intermediate_category.product_name_id','=','im_name.id')
                ->leftJoin('market','finished_product_category.market_id','market.id')
                ->leftJoin('specification','finished_product_category.specification_id','specification.id')
                ->leftJoin('user_management as pharmacist','intermediate_category.pharmacist_id','pharmacist.id')
                ->orderBy('IsHypothesis','desc')
                ->orderBy('finished_product_name','asc')
                ->get();

                $units = DB::table('unit')->where('active', true)->get();

                $historyCounts = DB::table('finished_product_category_history')
                        ->select('category_id', DB::raw('count(*) as total'))
                        ->groupBy('category_id')
                        ->get()
                        ->keyBy('category_id');

                // Ấn bản công thức MMS của từng mã TP: mã không có ở đây là mã chưa có công thức trên MMS.
                $mmsRevisions = mms_bom_revisions($datas->pluck('finished_product_code'));
                $hypothesisBomCounts = hypothesis_bom_counts(1);
                // Phân loại sản phẩm của TP = phân loại của mã BTP, tính theo API trong công thức (17/12/2026)
                $apiGroups = \App\Support\ApiProductGroup::forIntermediates($datas->pluck('intermediate_code'));

                session()->put(['title'=> 'DANH MỤC THÀNH PHẨM']);
                return view('pages.category.product.list',[
                        'datas' => $datas,
                        'intermediate_category' => $intermediate_category,
                        'productNames' => $productNames,
                        'markets' => $markets,
                        'specifications' => $specifications,
                        'units' => $units,
                        'historyCounts' => $historyCounts,
                        'mmsRevisions' => $mmsRevisions,
                        'hypothesisBomCounts' => $hypothesisBomCounts,
                        'apiGroups' => $apiGroups,
                ]);
        }

        public function store (Request $request) {

                //dd ($request->all());
                $validator = Validator::make($request->all(), [
                        'process_code' => 'required|unique:finished_product_category,process_code',
                        'finished_product_code' => 'required',
                        'product_name_id' => 'required',
                        'batch_qty' => 'required',
                        'market_id' => 'required',
                        'specification_id' => 'required'
                ], [
                        'process_code.unique' => 'Mã bán thành phẩm đã được liên kết với mà báng thành phẩm ',       
                        'finished_product_code.required' => 'Vui lòng nhập Mã Thành Phẩm',
                        'product_name_id.required' => 'Vui lòng chọn tên sản phẩm',
                        'batch_qty.required' => 'Vui lòng nhâp cỡ lô',
                        'market_id.required' => 'Vui lòng chọn thị trường',
                        'specification_id.required' => 'Vui lòng chọn qui cách',
                ]);
               
              

                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
                }

                // Cỡ lô của mã TP luôn bằng cỡ lô của mã BTP tương ứng nên lấy thẳng từ danh mục BTP,
                // không tin vào giá trị gửi lên (ô nhập trên form chỉ để xem).
                $intermediate = DB::table('intermediate_category')
                        ->where('intermediate_code', $request->intermediate_code)
                        ->first();

                // BTP chưa được Scheduler phân xưởng Chấp nhận thì chưa được dùng (App\Support\IntermediateApproval)
                if ($intermediate && (int) ($intermediate->approved ?? 1) !== 1) {
                        return redirect()->back()->with('error', 'Danh mục BTP ' . $request->intermediate_code
                                . ' chưa được Scheduler phân xưởng Chấp nhận, chưa tạo được mã thành phẩm.')->withInput();
                }

                DB::table('finished_product_category')->insert([
                        'process_code' => $request->process_code,
                        'finished_product_code' => $request->finished_product_code,
                        'intermediate_code' => $request->intermediate_code,
                        'product_name_id'=> $request->product_name_id,
                        'market_id'=> $request->market_id,
                        'specification_id' => $request->specification_id,
                        'batch_qty' => $intermediate->batch_qty ?? $request->batch_qty,
                        'unit_batch_qty'=> $intermediate->unit_batch_qty ?? $request->unit_batch_qty,
                        // ĐGSC → stage_code 7, ĐGTC → stage_code 10 (thường có cả 2; có mã chỉ làm ĐGTC)
                        'primary_parkaging'=> $request->primary_parkaging == "on"? true:false,
                        'secondary_parkaging' => $request->secondary_parkaging == "on"? true:false,
                        // In bao bì là việc phụ làm trước ĐGSC nên không có ĐGSC thì không đánh dấu
                        'print_packaging' => $request->primary_parkaging == "on" && $request->print_packaging == "on",
                         'IsHypothesis' => 0, // chức năng tạo mã giả định đã xoá 06/11/2026
                        'deparment_code'=> session('user')['production_code'],
                        'prepared_by' => session('user')['fullName'],
                        'created_at' => now(),
                ]);

                return redirect()->back()->with('success', 'Đã thêm thành công!');    
        }

        public function update(Request $request){
                //dd ($request->all());
                $validator = Validator::make($request->all(), [

                        'product_name_id' => 'required',
                        'batch_qty' => 'required',
                        'market_id' => 'required',
                        'specification_id' => 'required',
                        'change_reason' => 'required|string|max:500',
                ], [
                        'change_reason.required' => 'Vui lòng nhập lý do thay đổi.',
                        'change_reason.max' => 'Lý do thay đổi tối đa 500 ký tự.',
                        'product_name_id.required' => 'Vui lòng chọn tên sản phẩm',
                        'batch_qty.required' => 'Vui lòng nhâp cỡ lô',
                        'market_id.required' => 'Vui lòng chọn thị trường',
                        'specification_id.required' => 'Vui lòng chọn qui cách',
                ]);
                
                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
                } 
    
                 $this->logHistory($request->id);

                // Cỡ lô của mã TP luôn bằng cỡ lô của mã BTP tương ứng (xem
                // IntermediateCategoryController::syncFinishedProductBatch) nên lấy thẳng từ danh mục BTP.
                $intermediate_code = DB::table('finished_product_category')->where('id', $request->id)->value('intermediate_code');
                $intermediate = DB::table('intermediate_category')
                        ->where('intermediate_code', $intermediate_code)
                        ->first();

                 DB::table('finished_product_category')->where ('id', $request->id)->update([
                        'product_name_id'=> $request->product_name_id,
                        'market_id'=> $request->market_id,
                        'specification_id' => $request->specification_id,
                        'batch_qty' => $intermediate->batch_qty ?? $request->batch_qty,
                        'unit_batch_qty' => $intermediate->unit_batch_qty ?? $request->unit_batch_qty,
                        'primary_parkaging'=> $request->primary_parkaging == "on"? true:false,
                        'secondary_parkaging' => $request->secondary_parkaging == "on"? true:false,
                        // In bao bì là việc phụ làm trước ĐGSC nên không có ĐGSC thì không đánh dấu
                        'print_packaging' => $request->primary_parkaging == "on" && $request->print_packaging == "on",
                        'change_reason' => trim($request->change_reason),
                        'prepared_by' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);

                return redirect()->back()->with('success', 'Đã Cập nhật thành công!');   
        }

        public function deActive(Request $request){
        
                // Vô hiệu hóa (hoặc hủy mã giả định) bắt buộc có lý do; kích hoạt lại thì không cần
                $reason = trim((string) $request->deactive_reason);
                $isDeactivating = $request->IsHypothesis == 1 || $request->active;
                if ($isDeactivating && $reason === '') {
                        return redirect()->back()->with('error', 'Vui lòng nhập lý do vô hiệu hóa.');
                }
                if (mb_strlen($reason) > 480) {
                        return redirect()->back()->with('error', 'Lý do vô hiệu hóa tối đa 480 ký tự.');
                }

                $this->logHistory($request->id);

                if ($request->IsHypothesis == 1){
                        DB::table('finished_product_category')->where('id', $request->id)->update([
                                'cancel' => 1,
                                'change_reason' => 'Hủy mã giả định: ' . $reason,
                                'prepared_by' => session('user')['fullName'],
                                'updated_at' => now(),
                        ]);
                }else{
                        DB::table('finished_product_category')->where('id', $request->id)->update([
                                'Active' => !$request->active,
                                'change_reason' => $request->active ? 'Vô hiệu hóa: ' . $reason : 'Kích hoạt lại',
                                'prepared_by' => session('user')['fullName'],
                                'updated_at' => now(), 
                        ]);
                }

                return redirect()->back()->with('success', 'Vô Hiệu Hóa thành công!');
        }

        public function getJsonFPCategory(){

                $datas = DB::table('finished_product_category')
                ->where ('finished_product_category.active', 1)
                ->select(
                        'intermediate_category.intermediate_code',
                        'finished_product_category.deparment_code',

                        DB::raw("
                        GROUP_CONCAT(
                                DISTINCT finished_product_category.finished_product_code
                                SEPARATOR '\n'
                        ) AS finished_product_codes
                        "),

                        DB::raw("
                        GROUP_CONCAT(
                                DISTINCT product_name.name
                                SEPARATOR '\n'
                        ) AS product_names
                        "),

                        DB::raw("
                        GROUP_CONCAT(
                                DISTINCT market.code
                                SEPARATOR '\n'
                        ) AS markets
                        "),

                        DB::raw("
                        GROUP_CONCAT(
                                DISTINCT specification.name
                                SEPARATOR '\n'
                        ) AS specifications
                        "),

                        DB::raw("MAX(intermediate_category.batch_size) AS batch_size"),
                        DB::raw("MAX(intermediate_category.unit_batch_size) AS unit_batch_size")
                )
                ->leftJoin('intermediate_category','finished_product_category.intermediate_code','intermediate_category.intermediate_code')
                ->leftJoin('product_name','finished_product_category.product_name_id','product_name.id')
                ->leftJoin('market','finished_product_category.market_id','market.id')
                ->leftJoin('specification','finished_product_category.specification_id','specification.id')
                ->groupBy('intermediate_category.intermediate_code', 'finished_product_category.deparment_code')
                ->get();




                return response()->json([
                                'datas' => $datas
                ]);

        }

        public function save_bom(Request $request){
                Log::info ($request->all());
                $items = $request->items;

                if (empty($items)) {
                        return response()->json(['success' => false, 'message' => 'No items']);
                }

                $productCategoryId = $items[0]['product_caterogy_id'] ?? null;

                // Thiếu id danh mục thì mọi dòng lưu xuống đều mồ côi (product_caterogy_id NULL)
                // và không màn hình nào đọc lại được -> chặn ngay thay vì ghi rác.
                if (empty($productCategoryId)) {
                        Log::warning('save_bom: thiếu product_caterogy_id', ['items' => $items]);

                        return response()->json([
                                'success' => false,
                                'message' => 'Thiếu mã danh mục, vui lòng đóng cửa sổ và bấm lại nút tạo công thức.'
                        ], 422);
                }

                // id của intermediate_category và finished_product_category có thể trùng nhau nên
                // mọi thao tác trên bom_item đều phải giới hạn theo loại: 0 = nguyên liệu, 1 = bao bì.
                $matParType = $items[0]['mat_par_type'] ?? 0;

                // 1️⃣ Lấy danh sách code gửi lên
                $requestCodes = collect($items)->pluck('code')->toArray();

                 // 2️⃣ Soft delete những code không có trong request
                DB::table('bom_item')
                        ->where('product_caterogy_id', $productCategoryId)
                        ->where('mat_par_type', $matParType)
                        ->whereNotIn('code', $requestCodes)
                        ->update([
                                'active' => 0,
                                'updated_at' => now()
                        ]);

                // 3️⃣ Insert hoặc update + bật active lại
                foreach ($items as $item) {
                        if (!isset($item['code']) || empty($item['code'])) {
                                continue; // bỏ qua dòng không hợp lệ
                        }
                        
                        DB::table('bom_item')->updateOrInsert(
                        [
                                'product_caterogy_id' => $productCategoryId,
                                'mat_par_type' => $item['mat_par_type'] ?? $matParType,
                                'code' => $item['code'],
                        ],
                        [
                                'name' => $item['name'],
                                'qty' => $item['qty'],
                                'uom' => $item['uom'],
                                'Revno' => 0,
                                'active' => 1, // đảm bảo nếu thêm lại thì active lại
                                'updated_at' => now(),
                                'created_by' => session('user')['fullName'],
                        ]
                );
                }

                return response()->json(['success' => true]);
        }
    
}