<?php

namespace App\Http\Controllers\Pages\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Services\UserRoleSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
         public function index(){

                $groups = DB::table('stage_groups')->get();
                $deparments = DB::table('deparments')->where('active', true)->get();
                $roles = DB::table('roles')->where('active', 1)->get();

                // Hiện cả tài khoản đã vô hiệu (isActive = 0) để còn kích hoạt lại; tài khoản đang dùng xếp trước
                $datas = DB::table('user_management')
                    ->orderBy('isActive','desc')
                    ->orderBy('created_at','desc')
                    ->get()
                    ->map(function($user) {
                        // Lấy danh sách roles cho mỗi user
                        $roles = DB::table('roles')
                            ->join('user_role', 'roles.id', '=', 'user_role.role_id')
                            ->where('user_id', $user->id)
                            ->get();
                        
                        $user->role_ids = $roles->pluck('role_id')->toArray();
                        $user->role_names = $roles->pluck('name')->join(', ');
                        return $user;
                    });
               
                session()->put(['title'=> 'DANH SÁCH NGƯỜI DÙNG']);
           
                return view('pages.User.user.list',[
                        'datas' => $datas, 
                        'deparments' => $deparments, 
                        'roles' => $roles, 
                        'groups' => $groups]);
        }
    

        public function store (Request $request) {
                $validator = Validator::make($request->all(), [
                'userName' => 'required|string|max:10|min:5|unique:user_management,userName',
                'passWord' => [
                        'required','string','min:6','max:255',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/',],
                'fullName' => 'required|string|max:255|min:5',
                'userGroup' => 'required|array', // Chấp nhận mảng
                'deparment' => 'required',
                'mail' => 'required',
                'groupName' => 'required',

                ], [
                'userName.required' => 'Vui lòng nhập tên đăng nhập.',
                'userName.unique' => 'Tên đăng nhập đã tồn tại.',
                'userName.min' => 'Tên đăng nhập phải có ít nhất :min ký tự.',
                'userName.max' => 'Tên đăng nhập không vượt quá :max ký tự.',

                'passWord.required' => 'Vui lòng nhập mật khẩu.',
                'passWord.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
                'passWord.regex' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt.',
                
                'fullName.required' => 'Vui lòng nhập tên đăng nhập.',
                'fullName.min' => 'Tên người dùng phải có ít nhất :min ký tự.',
                'fullName.max' => 'Tên người dùng không vượt quá :max ký tự.',
                
                'userGroup.required' => 'Vui lòng chọn ít nhất một phân quyền',

                'deparment.required' => 'Vui chọn Phòng Ban',

                'mail.required' => 'Nếu Không Có Mail Vui Lòng Nhập NA',

                'groupName.required' => 'Vui lòng chọn tổ',

                ]);
               

                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'createErrors')->withInput($request->except('passWord'));
                }

                $userGroups = $request->userGroup; // Mảng role IDs
                $primaryRoleName = DB::table('roles')->where('id', $userGroups[0])->value('name');

                DB::transaction(function () use ($request, $userGroups, $primaryRoleName) {
                    $user_id = DB::table('user_management')->insertGetId([
                            'userName' => $request->userName,
                            'passWord' => Hash::make($request->passWord),
                            'fullName' => $request->fullName,
                            'userGroup' => $primaryRoleName, // Lưu role đầu tiên làm primary
                            'deparment' => $request->deparment,
                            'groupName' => $request->groupName,
                            'mail' => $request->mail,
                            'changePWdate' => today()->addDays((int) config('security.password_expiry_days', 90)),
                            'must_change_password' => 1, // Bắt buộc đổi mật khẩu ở lần đăng nhập đầu tiên
                            'failed_attempts' => 0,
                            'isLocked' => 0,
                            'prepareBy' => session('user')['fullName'] ?? 'Admin',
                            'created_at' => now(),
                    ]);

                    // user_role + userGroup (role chính) ghi cùng lúc
                    UserRoleSync::assign($user_id, $userGroups);
                    AuditTrialController::log('Tạo người dùng', 'user_management', $user_id, 'NA', self::describe($user_id));
                });

                return redirect()->back()->with('success', 'Đã thêm thành công!');    
        }

        public function update(Request $request){
               
                $rules = [
                    'fullName' => 'required|string|max:255|min:5',
                    'userGroup' => 'required|array',
                    'deparment' => 'required',
                    'mail' => 'required',
                    'groupName' => 'required',
                ];

                $messages = [
                    'fullName.required' => 'Vui lòng nhập tên người dùng.',
                    'userGroup.required' => 'Vui lòng chọn ít nhất một phân quyền',
                    'passWord.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự',
                    'passWord.regex' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt.',
                ];

                // Nếu có nhập mật khẩu mới thì mới validate mật khẩu
                if ($request->filled('passWord')) {
                    $rules['passWord'] = [
                        'required', 'string', 'min:6', 'max:255',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/',
                    ];
                }

                $validator = Validator::make($request->all(), $rules, $messages);
                
                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator, 'updateErrors')->withInput($request->except('passWord'));
                } 
                
                $userGroups = $request->userGroup;

                $updateData = [
                    'fullName' => $request->fullName,
                    'deparment' => $request->deparment,
                    'groupName' => $request->groupName,
                    'mail' => $request->mail,
                    'prepareBy' => session('user')['fullName'] ?? 'Admin',
                    'updated_at' => now(),
                ];

                // Chỉ cập nhật mật khẩu nếu có nhập mới
                if ($request->filled('passWord')) {
                    $updateData['passWord'] = Hash::make($request->passWord);
                }

                DB::transaction(function () use ($request, $updateData, $userGroups) {
                    $old = self::describe($request->id);
                    DB::table('user_management')->where('id', $request->id)->update($updateData);

                    // user_role + userGroup (role chính) ghi cùng lúc
                    UserRoleSync::assign((int) $request->id, $userGroups);
                    // Chỉ ghi là có đặt lại mật khẩu, không ghi mật khẩu / hash
                    AuditTrialController::log('Sửa người dùng', 'user_management', $request->id, $old,
                        self::describe($request->id) . (isset($updateData['passWord']) ? ' · Đặt lại mật khẩu' : ''));
                });

                return redirect()->back()->with('success', 'Đã cập nhật thành công!');   
        }

        public function deActive(string|int $id){
                
                $this->setActive($id, 0);

                return redirect()->back()->with('success', 'Vô Hiệu Hóa thành công!');
        }

        public function active(string|int $id){

                $this->setActive($id, 1);

                return redirect()->back()->with('success', 'Kích Hoạt thành công!');
        }

        private function setActive(string|int $id, int $active): void
        {
                DB::transaction(function () use ($id, $active) {
                    $old = self::describe($id);
                    DB::table('user_management')->where('id', $id)->update([
                        'isActive' => $active,
                        'prepareBy' => session('user')['fullName'],
                        'updated_at' => now(),
                    ]);
                    AuditTrialController::log($active ? 'Kích hoạt người dùng' : 'Vô hiệu hoá người dùng',
                        'user_management', $id, $old, self::describe($id));
                });
        }

        /** Thông tin tài khoản ghi vào audit trail (không có mật khẩu) */
        private static function describe(string|int $id): string
        {
                $u = DB::table('user_management')->where('id', $id)->first();
                if (!$u) {
                    return 'NA';
                }
                $roles = DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')
                    ->where('user_role.user_id', $id)->orderBy('roles.id')->pluck('roles.name')->implode(', ');

                return "User: {$u->userName} · Họ tên: {$u->fullName} · Role chính: {$u->userGroup} · Các role: {$roles}"
                    . " · Phòng ban: {$u->deparment} · Tổ: {$u->groupName} · Mail: {$u->mail}"
                    . ' · ' . ($u->isActive ? 'Đang dùng' : 'Vô hiệu');
        }
}
